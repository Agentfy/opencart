/**
 * Vite plugin that generates manifest.json in the same format as the old webpack plugin
 * Format: { files: { id, next, js: [], css: [] } }
 *
 * In dev mode, generates manifest with Vite dev server URLs for HMR support
 */

import type { Plugin, ResolvedConfig, OutputBundle, OutputChunk, OutputAsset, ViteDevServer } from 'vite'
import fs from 'fs'
import path from 'path'

interface IChunkInfo {
  id: string
  isEntry: boolean
  isDynamicEntry: boolean
  files: {
    js: string[]
    css: string[]
  }
  imports: string[]
  dynamicImports: string[]
}

interface IManifestNode {
  id: string
  next: IManifestNode | null
  js?: string[]
  css?: string[]
}

interface IManifestOptions {
  filename?: string
  extensions?: string[]
  prettyPrint?: boolean
  metadata?: unknown
}

function sortChunks(chunks: IChunkInfo[]): IChunkInfo[] {
  const entryChunks = chunks.filter(c => c.isEntry)
  const dynamicChunks = chunks.filter(c => c.isDynamicEntry)
  const otherChunks = chunks.filter(c => !c.isEntry && !c.isDynamicEntry)

  const sorted: IChunkInfo[] = []
  const visited = new Set<string>()

  const visit = (chunk: IChunkInfo): void => {
    if (visited.has(chunk.id)) return
    visited.add(chunk.id)

    for (const importName of chunk.imports) {
      const depChunk = chunks.find(c =>
        c.files.js.some(f => importName.includes(f.replace('.js', '')))
      )
      if (depChunk) {
        visit(depChunk)
      }
    }

    sorted.push(chunk)
  }

  entryChunks.forEach(visit)
  dynamicChunks.forEach(visit)
  otherChunks.forEach(visit)

  return sorted
}

function buildManifestStructure(chunks: IChunkInfo[]): IManifestNode | null {
  if (chunks.length === 0) return null

  const buildNode = (index: number): IManifestNode | null => {
    if (index >= chunks.length) return null

    const chunk = chunks[index]
    const node: IManifestNode = {
      id: chunk.id,
      next: buildNode(index + 1)
    }

    if (chunk.files.js.length > 0) {
      node.js = chunk.files.js
    }

    if (chunk.files.css.length > 0) {
      node.css = chunk.files.css
    }

    return node
  }

  return buildNode(0)
}

export default function assetsManifest(options: IManifestOptions = {}): Plugin {
  const opts: Required<IManifestOptions> = {
    filename: 'manifest.json',
    extensions: ['js', 'css'],
    prettyPrint: true,
    metadata: undefined,
    ...options
  }

  let config: ResolvedConfig

  return {
    name: 'vite-assets-manifest',

    configResolved(resolvedConfig: ResolvedConfig): void {
      config = resolvedConfig
    },

    configureServer(server: ViteDevServer): void {
      // Generate dev manifest when server starts
      server.httpServer?.once('listening', () => {
        const address = server.httpServer?.address()
        if (address && typeof address === 'object') {
          const protocol = server.config.server.https ? 'https' : 'http'
          const host = server.config.server.host || 'localhost'
          const port = address.port

          const devUrl = `${protocol}://${host === true ? 'localhost' : host}:${port}`

          // Find entry point
          const input = config.build.rollupOptions?.input
          let entryFile = 'src/main.ts'

          if (typeof input === 'string') {
            entryFile = path.relative(config.root, input)
          } else if (input && typeof input === 'object' && !Array.isArray(input)) {
            const entries = Object.values(input)
            if (entries.length > 0) {
              entryFile = path.relative(config.root, entries[0])
            }
          }

          const devManifest = {
            dev: true,
            files: {
              id: 'main',
              next: null,
              js: [`${devUrl}/@vite/client`, `${devUrl}/${entryFile}`],
              css: []
            }
          }

          // Write manifest to output directory
          const outDir = path.resolve(config.root, config.build.outDir)
          if (!fs.existsSync(outDir)) {
            fs.mkdirSync(outDir, { recursive: true })
          }

          const manifestPath = path.join(outDir, opts.filename)
          fs.writeFileSync(
            manifestPath,
            JSON.stringify(devManifest, null, opts.prettyPrint ? 2 : undefined)
          )

          console.log(`Dev manifest written to: ${manifestPath}`)
        }
      })
    },

    generateBundle(_outputOptions: unknown, bundle: OutputBundle): void {
      const chunks: IChunkInfo[] = []

      for (const [fileName, chunk] of Object.entries(bundle)) {
        if ((chunk as OutputChunk).type === 'chunk') {
          const outputChunk = chunk as OutputChunk
          const chunkInfo: IChunkInfo = {
            id: outputChunk.name || 'main',
            isEntry: outputChunk.isEntry,
            isDynamicEntry: outputChunk.isDynamicEntry,
            files: {
              js: [],
              css: []
            },
            imports: outputChunk.imports || [],
            dynamicImports: outputChunk.dynamicImports || []
          }

          if (fileName.endsWith('.js')) {
            chunkInfo.files.js.push(fileName)
          }

          if (outputChunk.viteMetadata?.importedCss) {
            chunkInfo.files.css = Array.from(outputChunk.viteMetadata.importedCss)
          }

          chunks.push(chunkInfo)
        }
      }

      for (const [fileName, asset] of Object.entries(bundle)) {
        if ((asset as OutputAsset).type === 'asset' && fileName.endsWith('.css')) {
          const isAssociated = chunks.some(chunk =>
            chunk.files.css.includes(fileName)
          )
          if (!isAssociated) {
            const entryChunk = chunks.find(c => c.isEntry)
            if (entryChunk) {
              entryChunk.files.css.push(fileName)
            }
          }
        }
      }

      const sortedChunks = sortChunks(chunks)
      const manifest = buildManifestStructure(sortedChunks)

      const manifestData = opts.metadata
        ? { files: manifest, metadata: opts.metadata }
        : { files: manifest }

      this.emitFile({
        type: 'asset',
        fileName: opts.filename,
        source: JSON.stringify(manifestData, null, opts.prettyPrint ? 2 : undefined)
      })
    }
  }
}
