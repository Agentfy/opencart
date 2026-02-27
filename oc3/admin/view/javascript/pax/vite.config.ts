import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'
import fs from 'fs'
import zlib from 'zlib'
import type { ServerResponse, IncomingMessage } from 'http'
import assetsManifest from './vite-manifest-plugin'

const host = process.env.HOST || 'localhost'
const port = Number(process.env.PORT) || 3000

// Find and read OpenCart config.php
const loadConfig = (): string | null => {
  let currentDir = path.resolve(__dirname, '../')
  while (currentDir !== '/') {
    const configPath = path.resolve(currentDir, 'config.php')
    if (fs.existsSync(configPath)) {
      return fs.readFileSync(configPath, 'utf-8')
    }
    currentDir = path.resolve(currentDir, '../')
  }
  return null
}

// Extract HTTP_SERVER from config.php
const getCurrentUrl = (config: string | null): string => {
  if (!config) return 'http://localhost:8080/admin/'
  const match = /define\(['"]HTTP_SERVER['"],\s*['"](.*)['"]/.exec(config)
  return match ? match[1] : 'http://localhost:8080/admin/'
}

// Get relative path from OpenCart root to output directory
const getDistRelativePath = (): string => {
  let currentDir = path.resolve(__dirname, '../')
  while (currentDir !== '/') {
    if (fs.existsSync(path.resolve(currentDir, 'config.php'))) {
      const rootDir = currentDir
      const distDir = path.resolve(__dirname, '../agentfy/')
      return distDir.replace(rootDir + '/', '')
    }
    currentDir = path.resolve(currentDir, '../')
  }
  return 'admin/view/javascript/agentfy/'
}

const config = loadConfig()
const currentUrl = getCurrentUrl(config)
const distRelativePath = getDistRelativePath()

// Parse URL - separate origin and pathname
const targetUrl = new URL(currentUrl)
const targetOrigin = targetUrl.origin
const targetPath = targetUrl.pathname.replace(/\/$/, '')

// Proxy URL keeps the same path structure
const proxyUrl = `http://${host}:${port}${targetPath}/`

console.log('OpenCart URL:', currentUrl)
console.log('Target Origin:', targetOrigin)
console.log('Target Path:', targetPath)
console.log('Proxy URL:', proxyUrl)
console.log('Dist path:', distRelativePath)

export default defineConfig({
  plugins: [
    vue(),
    assetsManifest({
      filename: 'manifest.json',
      prettyPrint: true
    })
  ],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
      '#common': path.resolve(__dirname, './src/slices/common'),
      '#settings': path.resolve(__dirname, './src/slices/settings'),
      '#sources': path.resolve(__dirname, './src/slices/sources'),
      '#chat': path.resolve(__dirname, './src/slices/chat'),
      '#agents': path.resolve(__dirname, './src/slices/agents'),
      '#display': path.resolve(__dirname, './src/slices/display'),
      '#launch': path.resolve(__dirname, './src/slices/launch')
    }
  },
  base: '',
  build: {
    outDir: '../agentfy',
    emptyOutDir: true,
    rollupOptions: {
      input: path.resolve(__dirname, 'src/main.ts'),
      output: {
        entryFileNames: '[hash].bundle.js',
        chunkFileNames: '[hash].chunk.js',
        assetFileNames: '[hash].[ext]'
      }
    }
  },
  server: {
    host: host,
    port: port,
    strictPort: true,
    hmr: {
      host: host,
      port: port,
      protocol: 'ws'
    },
    cors: true,
    proxy: {
      [targetPath]: {
        target: targetOrigin,
        changeOrigin: true,
        secure: false,
        configure: (proxy) => {
          proxy.on('proxyRes', (proxyRes, _req: IncomingMessage, res: ServerResponse) => {
            const contentType = proxyRes.headers['content-type'] || ''

            if (!contentType.includes('text/html')) {
              return
            }

            const originalWrite = res.write.bind(res)
            const originalEnd = res.end.bind(res)
            const body: Buffer[] = []

            res.write = function (chunk: unknown): boolean {
              if (chunk) body.push(chunk as Buffer)
              return true
            }

            res.end = function (chunk?: unknown): ServerResponse {
              if (chunk) body.push(chunk as Buffer)

              let buffer = Buffer.concat(body)
              const isGzipped = proxyRes.headers['content-encoding'] === 'gzip'

              try {
                let html = isGzipped
                  ? zlib.gunzipSync(buffer).toString('utf-8')
                  : buffer.toString('utf-8')

                html = html.split(currentUrl).join(proxyUrl)

                const escapedOriginal = currentUrl.replace(/\//g, '\\/')
                const escapedProxy = proxyUrl.replace(/\//g, '\\/')
                html = html.split(escapedOriginal).join(escapedProxy)

                const protocolLessOriginal = currentUrl.replace(/^https?:/, '')
                const protocolLessProxy = proxyUrl.replace(/^https?:/, '')
                html = html.split(protocolLessOriginal).join(protocolLessProxy)

                let newBuffer = Buffer.from(html, 'utf-8')

                if (isGzipped) {
                  newBuffer = zlib.gzipSync(newBuffer)
                }

                res.setHeader('content-length', newBuffer.length)

                originalWrite(newBuffer)
                originalEnd()
              } catch (e) {
                console.error('Proxy transform error:', (e as Error).message)
                originalWrite(buffer)
                originalEnd()
              }
              return res
            }
          })
        }
      }
    }
  }
})
