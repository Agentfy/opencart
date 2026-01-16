<?php
namespace Opencart\Catalog\Model\Extension\Agentfy\Module;

class Admin extends \Opencart\System\Engine\Model {

  /**
   * Get all available admin tools schemas
   *
   * @return array
   */
  public function getAllToolsSchemas(): array {
    return [
      $this->getListProductsSchema(),
      $this->getGetProductSchema(),
      $this->getCreateProductSchema(),
      $this->getUpdateProductSchema(),
      $this->getDeleteProductSchema(),
      $this->getListCategoriesSchema(),
      $this->getGetCategorySchema(),
      $this->getCreateCategorySchema(),
      $this->getUpdateCategorySchema(),
      $this->getDeleteCategorySchema(),
      $this->getListManufacturersSchema(),
      $this->getGetManufacturerSchema(),
      $this->getCreateManufacturerSchema(),
      $this->getUpdateManufacturerSchema(),
      $this->getDeleteManufacturerSchema(),
    ];
  }

  // ==================== PRODUCTS ====================

  public function getListProductsSchema(): array {
    return [
      'name' => 'admin_list_products',
      'description' => 'Get list of products from admin catalog with filtering options',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'filter_name' => [
            'type' => 'string',
            'description' => 'Filter by product name'
          ],
          'filter_model' => [
            'type' => 'string',
            'description' => 'Filter by product model/SKU'
          ],
          'filter_status' => [
            'type' => 'integer',
            'description' => 'Filter by status (0 = disabled, 1 = enabled)',
            'enum' => [0, 1]
          ],
          'sort' => [
            'type' => 'string',
            'description' => 'Sort field',
            'enum' => ['pd.name', 'p.model', 'p.price', 'p.quantity', 'p.status', 'p.sort_order']
          ],
          'order' => [
            'type' => 'string',
            'description' => 'Sort order',
            'enum' => ['ASC', 'DESC']
          ],
          'page' => [
            'type' => 'integer',
            'description' => 'Page number (starts from 1)'
          ],
          'limit' => [
            'type' => 'integer',
            'description' => 'Number of products per page (max 100)'
          ]
        ]
      ]
    ];
  }

  public function listProducts(array $args): array {
    $filter_data = [
      'start' => 0,
      'limit' => 20
    ];

    if (!empty($args['filter_name'])) {
      $filter_data['filter_name'] = $args['filter_name'];
    }
    if (!empty($args['filter_model'])) {
      $filter_data['filter_model'] = $args['filter_model'];
    }
    if (isset($args['filter_status'])) {
      $filter_data['filter_status'] = (int)$args['filter_status'];
    }
    if (!empty($args['sort'])) {
      $filter_data['sort'] = $args['sort'];
    }
    if (!empty($args['order'])) {
      $filter_data['order'] = $args['order'];
    }

    $page = !empty($args['page']) ? max(1, (int)$args['page']) : 1;
    $limit = !empty($args['limit']) ? min(100, max(1, (int)$args['limit'])) : 20;

    $filter_data['start'] = ($page - 1) * $limit;
    $filter_data['limit'] = $limit;

    $products = $this->getProducts($filter_data);
    $total = $this->getTotalProducts($filter_data);

    $products_list = [];
    foreach ($products as $product) {
      $products_list[] = [
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'price' => (float)$product['price'],
        'quantity' => (int)$product['quantity'],
        'status' => (int)$product['status'],
        'image' => $product['image'] ?? ''
      ];
    }

    return [
      'success' => true,
      'total' => $total,
      'page' => $page,
      'limit' => $limit,
      'products' => $products_list
    ];
  }

  public function getGetProductSchema(): array {
    return [
      'name' => 'admin_get_product',
      'description' => 'Get detailed information about a specific product',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'product_id' => [
            'type' => 'integer',
            'description' => 'Product ID'
          ]
        ],
        'required' => ['product_id']
      ]
    ];
  }

  public function getProduct(array $args): array {
    if (empty($args['product_id'])) {
      return ['success' => false, 'error' => 'product_id is required'];
    }

    $product_id = (int)$args['product_id'];
    $product = $this->getProductById($product_id);

    if (!$product) {
      return ['success' => false, 'error' => 'Product not found'];
    }

    $descriptions = $this->getProductDescriptions($product_id);
    $categories = $this->getProductCategories($product_id);

    return [
      'success' => true,
      'product' => [
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'] ?? '',
        'model' => $product['model'],
        'sku' => $product['sku'] ?? '',
        'price' => (float)$product['price'],
        'quantity' => (int)$product['quantity'],
        'status' => (int)$product['status'],
        'image' => $product['image'] ?? '',
        'manufacturer_id' => (int)($product['manufacturer_id'] ?? 0),
        'weight' => (float)($product['weight'] ?? 0),
        'length' => (float)($product['length'] ?? 0),
        'width' => (float)($product['width'] ?? 0),
        'height' => (float)($product['height'] ?? 0),
        'sort_order' => (int)($product['sort_order'] ?? 0),
        'descriptions' => $descriptions,
        'categories' => array_column($categories, 'category_id')
      ]
    ];
  }

  public function getCreateProductSchema(): array {
    return [
      'name' => 'admin_create_product',
      'description' => 'Create a new product in the catalog',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'model' => [
            'type' => 'string',
            'description' => 'Product model/SKU (required)'
          ],
          'name' => [
            'type' => 'object',
            'description' => 'Product names by language_id, e.g. {"1": "Product Name"}',
            'additionalProperties' => ['type' => 'string']
          ],
          'description' => [
            'type' => 'object',
            'description' => 'Product descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_title' => [
            'type' => 'object',
            'description' => 'Meta titles by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_description' => [
            'type' => 'object',
            'description' => 'Meta descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_keyword' => [
            'type' => 'object',
            'description' => 'Meta keywords by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'tag' => [
            'type' => 'object',
            'description' => 'Product tags by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'price' => [
            'type' => 'number',
            'description' => 'Product price'
          ],
          'quantity' => [
            'type' => 'integer',
            'description' => 'Stock quantity'
          ],
          'status' => [
            'type' => 'integer',
            'description' => 'Product status (0 = disabled, 1 = enabled)',
            'enum' => [0, 1]
          ],
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          ],
          'categories' => [
            'type' => 'array',
            'description' => 'Array of category IDs',
            'items' => ['type' => 'integer']
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Main image path (relative to image folder)'
          ],
          'weight' => [
            'type' => 'number',
            'description' => 'Product weight'
          ],
          'length' => [
            'type' => 'number',
            'description' => 'Product length'
          ],
          'width' => [
            'type' => 'number',
            'description' => 'Product width'
          ],
          'height' => [
            'type' => 'number',
            'description' => 'Product height'
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ],
          'sku' => [
            'type' => 'string',
            'description' => 'SKU code'
          ],
          'minimum' => [
            'type' => 'integer',
            'description' => 'Minimum quantity for order'
          ],
          'subtract' => [
            'type' => 'integer',
            'description' => 'Subtract stock (0 = no, 1 = yes)',
            'enum' => [0, 1]
          ],
          'stock_status_id' => [
            'type' => 'integer',
            'description' => 'Stock status ID when out of stock'
          ],
          'tax_class_id' => [
            'type' => 'integer',
            'description' => 'Tax class ID'
          ]
        ],
        'required' => ['model', 'name']
      ]
    ];
  }

  public function createProduct(array $args): array {
    if (empty($args['model'])) {
      return ['success' => false, 'error' => 'model is required'];
    }
    if (empty($args['name'])) {
      return ['success' => false, 'error' => 'name is required'];
    }

    $languages = $this->getLanguages();
    $default_language_id = $this->config->get('config_language_id');

    try {
      // Insert main product
      $this->db->query("INSERT INTO " . DB_PREFIX . "product SET
        model = '" . $this->db->escape($args['model']) . "',
        sku = '" . $this->db->escape($args['sku'] ?? '') . "',
        upc = '',
        ean = '',
        jan = '',
        isbn = '',
        mpn = '',
        location = '',
        quantity = '" . (int)($args['quantity'] ?? 0) . "',
        minimum = '" . (int)($args['minimum'] ?? 1) . "',
        subtract = '" . (int)($args['subtract'] ?? 1) . "',
        stock_status_id = '" . (int)($args['stock_status_id'] ?? $this->config->get('config_stock_status_id')) . "',
        date_available = '" . $this->db->escape(date('Y-m-d')) . "',
        manufacturer_id = '" . (int)($args['manufacturer_id'] ?? 0) . "',
        shipping = '1',
        price = '" . (float)($args['price'] ?? 0) . "',
        points = '0',
        weight = '" . (float)($args['weight'] ?? 0) . "',
        weight_class_id = '" . (int)($this->config->get('config_weight_class_id')) . "',
        length = '" . (float)($args['length'] ?? 0) . "',
        width = '" . (float)($args['width'] ?? 0) . "',
        height = '" . (float)($args['height'] ?? 0) . "',
        length_class_id = '" . (int)($this->config->get('config_length_class_id')) . "',
        status = '" . (int)($args['status'] ?? 1) . "',
        tax_class_id = '" . (int)($args['tax_class_id'] ?? 0) . "',
        sort_order = '" . (int)($args['sort_order'] ?? 0) . "',
        image = '" . $this->db->escape($args['image'] ?? '') . "',
        date_added = NOW(),
        date_modified = NOW()");

      $product_id = $this->db->getLastId();

      // Insert descriptions for each language
      foreach ($languages as $language) {
        $lang_id = $language['language_id'];
        $name = $args['name'][$lang_id] ?? ($args['name'][$default_language_id] ?? '');
        $description = $args['description'][$lang_id] ?? ($args['description'][$default_language_id] ?? '');
        $meta_title = $args['meta_title'][$lang_id] ?? ($args['meta_title'][$default_language_id] ?? $name);
        $meta_description = $args['meta_description'][$lang_id] ?? ($args['meta_description'][$default_language_id] ?? '');
        $meta_keyword = $args['meta_keyword'][$lang_id] ?? ($args['meta_keyword'][$default_language_id] ?? '');
        $tag = $args['tag'][$lang_id] ?? ($args['tag'][$default_language_id] ?? '');

        $this->db->query("INSERT INTO " . DB_PREFIX . "product_description SET
          product_id = '" . (int)$product_id . "',
          language_id = '" . (int)$lang_id . "',
          name = '" . $this->db->escape($name) . "',
          description = '" . $this->db->escape($description) . "',
          tag = '" . $this->db->escape($tag) . "',
          meta_title = '" . $this->db->escape($meta_title) . "',
          meta_description = '" . $this->db->escape($meta_description) . "',
          meta_keyword = '" . $this->db->escape($meta_keyword) . "'");
      }

      // Insert product to store
      $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_store SET
        product_id = '" . (int)$product_id . "',
        store_id = '0'");

      // Insert categories
      if (!empty($args['categories'])) {
        foreach ($args['categories'] as $category_id) {
          $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_category SET
            product_id = '" . (int)$product_id . "',
            category_id = '" . (int)$category_id . "'");
        }
      }

      return [
        'success' => true,
        'product_id' => $product_id,
        'message' => 'Product created successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getUpdateProductSchema(): array {
    return [
      'name' => 'admin_update_product',
      'description' => 'Update an existing product',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'product_id' => [
            'type' => 'integer',
            'description' => 'Product ID to update (required)'
          ],
          'model' => [
            'type' => 'string',
            'description' => 'Product model/SKU'
          ],
          'name' => [
            'type' => 'object',
            'description' => 'Product names by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'description' => [
            'type' => 'object',
            'description' => 'Product descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_title' => [
            'type' => 'object',
            'description' => 'Meta titles by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_description' => [
            'type' => 'object',
            'description' => 'Meta descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_keyword' => [
            'type' => 'object',
            'description' => 'Meta keywords by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'tag' => [
            'type' => 'object',
            'description' => 'Product tags by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'price' => [
            'type' => 'number',
            'description' => 'Product price'
          ],
          'quantity' => [
            'type' => 'integer',
            'description' => 'Stock quantity'
          ],
          'status' => [
            'type' => 'integer',
            'description' => 'Product status (0 = disabled, 1 = enabled)',
            'enum' => [0, 1]
          ],
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          ],
          'categories' => [
            'type' => 'array',
            'description' => 'Array of category IDs',
            'items' => ['type' => 'integer']
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Main image path'
          ],
          'weight' => [
            'type' => 'number',
            'description' => 'Product weight'
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ]
        ],
        'required' => ['product_id']
      ]
    ];
  }

  public function updateProduct(array $args): array {
    if (empty($args['product_id'])) {
      return ['success' => false, 'error' => 'product_id is required'];
    }

    $product_id = (int)$args['product_id'];
    $existing = $this->getProductById($product_id);

    if (!$existing) {
      return ['success' => false, 'error' => 'Product not found'];
    }

    try {
      // Build update query
      $updates = [];
      if (isset($args['model'])) $updates[] = "model = '" . $this->db->escape($args['model']) . "'";
      if (isset($args['sku'])) $updates[] = "sku = '" . $this->db->escape($args['sku']) . "'";
      if (isset($args['price'])) $updates[] = "price = '" . (float)$args['price'] . "'";
      if (isset($args['quantity'])) $updates[] = "quantity = '" . (int)$args['quantity'] . "'";
      if (isset($args['status'])) $updates[] = "status = '" . (int)$args['status'] . "'";
      if (isset($args['manufacturer_id'])) $updates[] = "manufacturer_id = '" . (int)$args['manufacturer_id'] . "'";
      if (isset($args['weight'])) $updates[] = "weight = '" . (float)$args['weight'] . "'";
      if (isset($args['length'])) $updates[] = "length = '" . (float)$args['length'] . "'";
      if (isset($args['width'])) $updates[] = "width = '" . (float)$args['width'] . "'";
      if (isset($args['height'])) $updates[] = "height = '" . (float)$args['height'] . "'";
      if (isset($args['sort_order'])) $updates[] = "sort_order = '" . (int)$args['sort_order'] . "'";
      if (isset($args['image'])) $updates[] = "image = '" . $this->db->escape($args['image']) . "'";

      if (!empty($updates)) {
        $updates[] = "date_modified = NOW()";
        $this->db->query("UPDATE " . DB_PREFIX . "product SET " . implode(', ', $updates) . " WHERE product_id = '" . (int)$product_id . "'");
      }

      // Update descriptions if provided
      if (!empty($args['name']) || !empty($args['description']) || !empty($args['meta_title'])) {
        $languages = $this->getLanguages();
        foreach ($languages as $language) {
          $lang_id = $language['language_id'];
          $desc_updates = [];

          if (!empty($args['name'][$lang_id])) {
            $desc_updates[] = "name = '" . $this->db->escape($args['name'][$lang_id]) . "'";
          }
          if (!empty($args['description'][$lang_id])) {
            $desc_updates[] = "description = '" . $this->db->escape($args['description'][$lang_id]) . "'";
          }
          if (!empty($args['meta_title'][$lang_id])) {
            $desc_updates[] = "meta_title = '" . $this->db->escape($args['meta_title'][$lang_id]) . "'";
          }
          if (!empty($args['meta_description'][$lang_id])) {
            $desc_updates[] = "meta_description = '" . $this->db->escape($args['meta_description'][$lang_id]) . "'";
          }
          if (!empty($args['meta_keyword'][$lang_id])) {
            $desc_updates[] = "meta_keyword = '" . $this->db->escape($args['meta_keyword'][$lang_id]) . "'";
          }
          if (!empty($args['tag'][$lang_id])) {
            $desc_updates[] = "tag = '" . $this->db->escape($args['tag'][$lang_id]) . "'";
          }

          if (!empty($desc_updates)) {
            $this->db->query("UPDATE " . DB_PREFIX . "product_description SET " . implode(', ', $desc_updates) . " WHERE product_id = '" . (int)$product_id . "' AND language_id = '" . (int)$lang_id . "'");
          }
        }
      }

      // Update categories if provided
      if (isset($args['categories'])) {
        $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
        foreach ($args['categories'] as $category_id) {
          $this->db->query("INSERT INTO " . DB_PREFIX . "product_to_category SET product_id = '" . (int)$product_id . "', category_id = '" . (int)$category_id . "'");
        }
      }

      return [
        'success' => true,
        'product_id' => $product_id,
        'message' => 'Product updated successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getDeleteProductSchema(): array {
    return [
      'name' => 'admin_delete_product',
      'description' => 'Delete a product from the catalog',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'product_id' => [
            'type' => 'integer',
            'description' => 'Product ID to delete'
          ]
        ],
        'required' => ['product_id']
      ]
    ];
  }

  public function deleteProduct(array $args): array {
    if (empty($args['product_id'])) {
      return ['success' => false, 'error' => 'product_id is required'];
    }

    $product_id = (int)$args['product_id'];
    $existing = $this->getProductById($product_id);

    if (!$existing) {
      return ['success' => false, 'error' => 'Product not found'];
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_description WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_store WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_image WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_special WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_id . "'");

      return [
        'success' => true,
        'message' => 'Product deleted successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  // ==================== CATEGORIES ====================

  public function getListCategoriesSchema(): array {
    return [
      'name' => 'admin_list_categories',
      'description' => 'Get list of categories from admin catalog',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'filter_name' => [
            'type' => 'string',
            'description' => 'Filter by category name'
          ],
          'filter_status' => [
            'type' => 'integer',
            'description' => 'Filter by status (0 = disabled, 1 = enabled)',
            'enum' => [0, 1]
          ],
          'page' => [
            'type' => 'integer',
            'description' => 'Page number'
          ],
          'limit' => [
            'type' => 'integer',
            'description' => 'Items per page (max 100)'
          ]
        ]
      ]
    ];
  }

  public function listCategories(array $args): array {
    $page = !empty($args['page']) ? max(1, (int)$args['page']) : 1;
    $limit = !empty($args['limit']) ? min(100, max(1, (int)$args['limit'])) : 20;
    $start = ($page - 1) * $limit;

    $sql = "SELECT c.category_id, cd.name, c.parent_id, c.sort_order, c.status, c.image
            FROM " . DB_PREFIX . "category c
            LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id)
            WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

    if (!empty($args['filter_name'])) {
      $sql .= " AND cd.name LIKE '%" . $this->db->escape($args['filter_name']) . "%'";
    }
    if (isset($args['filter_status'])) {
      $sql .= " AND c.status = '" . (int)$args['filter_status'] . "'";
    }

    $sql .= " ORDER BY cd.name ASC LIMIT " . (int)$start . "," . (int)$limit;

    $query = $this->db->query($sql);

    // Get total
    $sql_total = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "category c
                  LEFT JOIN " . DB_PREFIX . "category_description cd ON (c.category_id = cd.category_id)
                  WHERE cd.language_id = '" . (int)$this->config->get('config_language_id') . "'";
    if (!empty($args['filter_name'])) {
      $sql_total .= " AND cd.name LIKE '%" . $this->db->escape($args['filter_name']) . "%'";
    }
    if (isset($args['filter_status'])) {
      $sql_total .= " AND c.status = '" . (int)$args['filter_status'] . "'";
    }
    $total_query = $this->db->query($sql_total);
    $total = $total_query->row['total'];

    $categories_list = [];
    foreach ($query->rows as $category) {
      $categories_list[] = [
        'category_id' => (int)$category['category_id'],
        'name' => $category['name'],
        'parent_id' => (int)$category['parent_id'],
        'sort_order' => (int)$category['sort_order'],
        'status' => (int)$category['status'],
        'image' => $category['image'] ?? ''
      ];
    }

    return [
      'success' => true,
      'total' => (int)$total,
      'page' => $page,
      'limit' => $limit,
      'categories' => $categories_list
    ];
  }

  public function getGetCategorySchema(): array {
    return [
      'name' => 'admin_get_category',
      'description' => 'Get detailed information about a specific category',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'category_id' => [
            'type' => 'integer',
            'description' => 'Category ID'
          ]
        ],
        'required' => ['category_id']
      ]
    ];
  }

  public function getCategory(array $args): array {
    if (empty($args['category_id'])) {
      return ['success' => false, 'error' => 'category_id is required'];
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");

    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Category not found'];
    }

    $category = $query->row;
    $descriptions = $this->getCategoryDescriptions($category_id);

    return [
      'success' => true,
      'category' => [
        'category_id' => (int)$category['category_id'],
        'parent_id' => (int)$category['parent_id'],
        'sort_order' => (int)$category['sort_order'],
        'status' => (int)$category['status'],
        'image' => $category['image'] ?? '',
        'descriptions' => $descriptions
      ]
    ];
  }

  public function getCreateCategorySchema(): array {
    return [
      'name' => 'admin_create_category',
      'description' => 'Create a new category',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'name' => [
            'type' => 'object',
            'description' => 'Category names by language_id, e.g. {"1": "Category Name"}',
            'additionalProperties' => ['type' => 'string']
          ],
          'description' => [
            'type' => 'object',
            'description' => 'Category descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_title' => [
            'type' => 'object',
            'description' => 'Meta titles by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_description' => [
            'type' => 'object',
            'description' => 'Meta descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_keyword' => [
            'type' => 'object',
            'description' => 'Meta keywords by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'parent_id' => [
            'type' => 'integer',
            'description' => 'Parent category ID (0 for root category)'
          ],
          'status' => [
            'type' => 'integer',
            'description' => 'Category status (0 = disabled, 1 = enabled)',
            'enum' => [0, 1]
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Category image path'
          ],
          'top' => [
            'type' => 'integer',
            'description' => 'Show in top menu (0 = no, 1 = yes)',
            'enum' => [0, 1]
          ],
          'column' => [
            'type' => 'integer',
            'description' => 'Number of columns in category page'
          ]
        ],
        'required' => ['name']
      ]
    ];
  }

  public function createCategory(array $args): array {
    if (empty($args['name'])) {
      return ['success' => false, 'error' => 'name is required'];
    }

    $languages = $this->getLanguages();
    $default_language_id = $this->config->get('config_language_id');

    try {
      $this->db->query("INSERT INTO " . DB_PREFIX . "category SET
        parent_id = '" . (int)($args['parent_id'] ?? 0) . "',
        `top` = '" . (int)($args['top'] ?? 0) . "',
        `column` = '" . (int)($args['column'] ?? 1) . "',
        sort_order = '" . (int)($args['sort_order'] ?? 0) . "',
        status = '" . (int)($args['status'] ?? 1) . "',
        image = '" . $this->db->escape($args['image'] ?? '') . "',
        date_added = NOW(),
        date_modified = NOW()");

      $category_id = $this->db->getLastId();

      foreach ($languages as $language) {
        $lang_id = $language['language_id'];
        $name = $args['name'][$lang_id] ?? ($args['name'][$default_language_id] ?? '');
        $description = $args['description'][$lang_id] ?? ($args['description'][$default_language_id] ?? '');
        $meta_title = $args['meta_title'][$lang_id] ?? ($args['meta_title'][$default_language_id] ?? $name);
        $meta_description = $args['meta_description'][$lang_id] ?? ($args['meta_description'][$default_language_id] ?? '');
        $meta_keyword = $args['meta_keyword'][$lang_id] ?? ($args['meta_keyword'][$default_language_id] ?? '');

        $this->db->query("INSERT INTO " . DB_PREFIX . "category_description SET
          category_id = '" . (int)$category_id . "',
          language_id = '" . (int)$lang_id . "',
          name = '" . $this->db->escape($name) . "',
          description = '" . $this->db->escape($description) . "',
          meta_title = '" . $this->db->escape($meta_title) . "',
          meta_description = '" . $this->db->escape($meta_description) . "',
          meta_keyword = '" . $this->db->escape($meta_keyword) . "'");
      }

      // Add to store
      $this->db->query("INSERT INTO " . DB_PREFIX . "category_to_store SET category_id = '" . (int)$category_id . "', store_id = '0'");

      // Update path
      $level = 0;
      $parent_id = (int)($args['parent_id'] ?? 0);
      $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category_path WHERE category_id = '" . (int)$parent_id . "' ORDER BY level ASC");
      foreach ($query->rows as $result) {
        $this->db->query("INSERT INTO " . DB_PREFIX . "category_path SET category_id = '" . (int)$category_id . "', path_id = '" . (int)$result['path_id'] . "', level = '" . (int)$level . "'");
        $level++;
      }
      $this->db->query("INSERT INTO " . DB_PREFIX . "category_path SET category_id = '" . (int)$category_id . "', path_id = '" . (int)$category_id . "', level = '" . (int)$level . "'");

      return [
        'success' => true,
        'category_id' => $category_id,
        'message' => 'Category created successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getUpdateCategorySchema(): array {
    return [
      'name' => 'admin_update_category',
      'description' => 'Update an existing category',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'category_id' => [
            'type' => 'integer',
            'description' => 'Category ID to update (required)'
          ],
          'name' => [
            'type' => 'object',
            'description' => 'Category names by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'description' => [
            'type' => 'object',
            'description' => 'Category descriptions by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'meta_title' => [
            'type' => 'object',
            'description' => 'Meta titles by language_id',
            'additionalProperties' => ['type' => 'string']
          ],
          'parent_id' => [
            'type' => 'integer',
            'description' => 'Parent category ID'
          ],
          'status' => [
            'type' => 'integer',
            'description' => 'Category status',
            'enum' => [0, 1]
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Category image path'
          ]
        ],
        'required' => ['category_id']
      ]
    ];
  }

  public function updateCategory(array $args): array {
    if (empty($args['category_id'])) {
      return ['success' => false, 'error' => 'category_id is required'];
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Category not found'];
    }

    try {
      $updates = [];
      if (isset($args['parent_id'])) $updates[] = "parent_id = '" . (int)$args['parent_id'] . "'";
      if (isset($args['top'])) $updates[] = "`top` = '" . (int)$args['top'] . "'";
      if (isset($args['column'])) $updates[] = "`column` = '" . (int)$args['column'] . "'";
      if (isset($args['sort_order'])) $updates[] = "sort_order = '" . (int)$args['sort_order'] . "'";
      if (isset($args['status'])) $updates[] = "status = '" . (int)$args['status'] . "'";
      if (isset($args['image'])) $updates[] = "image = '" . $this->db->escape($args['image']) . "'";

      if (!empty($updates)) {
        $updates[] = "date_modified = NOW()";
        $this->db->query("UPDATE " . DB_PREFIX . "category SET " . implode(', ', $updates) . " WHERE category_id = '" . (int)$category_id . "'");
      }

      // Update descriptions
      if (!empty($args['name']) || !empty($args['description']) || !empty($args['meta_title'])) {
        $languages = $this->getLanguages();
        foreach ($languages as $language) {
          $lang_id = $language['language_id'];
          $desc_updates = [];

          if (!empty($args['name'][$lang_id])) {
            $desc_updates[] = "name = '" . $this->db->escape($args['name'][$lang_id]) . "'";
          }
          if (!empty($args['description'][$lang_id])) {
            $desc_updates[] = "description = '" . $this->db->escape($args['description'][$lang_id]) . "'";
          }
          if (!empty($args['meta_title'][$lang_id])) {
            $desc_updates[] = "meta_title = '" . $this->db->escape($args['meta_title'][$lang_id]) . "'";
          }
          if (!empty($args['meta_description'][$lang_id])) {
            $desc_updates[] = "meta_description = '" . $this->db->escape($args['meta_description'][$lang_id]) . "'";
          }
          if (!empty($args['meta_keyword'][$lang_id])) {
            $desc_updates[] = "meta_keyword = '" . $this->db->escape($args['meta_keyword'][$lang_id]) . "'";
          }

          if (!empty($desc_updates)) {
            $this->db->query("UPDATE " . DB_PREFIX . "category_description SET " . implode(', ', $desc_updates) . " WHERE category_id = '" . (int)$category_id . "' AND language_id = '" . (int)$lang_id . "'");
          }
        }
      }

      return [
        'success' => true,
        'category_id' => $category_id,
        'message' => 'Category updated successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getDeleteCategorySchema(): array {
    return [
      'name' => 'admin_delete_category',
      'description' => 'Delete a category',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'category_id' => [
            'type' => 'integer',
            'description' => 'Category ID to delete'
          ]
        ],
        'required' => ['category_id']
      ]
    ];
  }

  public function deleteCategory(array $args): array {
    if (empty($args['category_id'])) {
      return ['success' => false, 'error' => 'category_id is required'];
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Category not found'];
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_description WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_to_store WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_path WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_category WHERE category_id = '" . (int)$category_id . "'");

      return [
        'success' => true,
        'message' => 'Category deleted successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  // ==================== MANUFACTURERS ====================

  public function getListManufacturersSchema(): array {
    return [
      'name' => 'admin_list_manufacturers',
      'description' => 'Get list of manufacturers',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'filter_name' => [
            'type' => 'string',
            'description' => 'Filter by manufacturer name'
          ],
          'page' => [
            'type' => 'integer',
            'description' => 'Page number'
          ],
          'limit' => [
            'type' => 'integer',
            'description' => 'Items per page (max 100)'
          ]
        ]
      ]
    ];
  }

  public function listManufacturers(array $args): array {
    $page = !empty($args['page']) ? max(1, (int)$args['page']) : 1;
    $limit = !empty($args['limit']) ? min(100, max(1, (int)$args['limit'])) : 20;
    $start = ($page - 1) * $limit;

    $sql = "SELECT * FROM " . DB_PREFIX . "manufacturer";
    $where = [];

    if (!empty($args['filter_name'])) {
      $where[] = "name LIKE '%" . $this->db->escape($args['filter_name']) . "%'";
    }

    if (!empty($where)) {
      $sql .= " WHERE " . implode(' AND ', $where);
    }

    $sql .= " ORDER BY name ASC LIMIT " . (int)$start . "," . (int)$limit;

    $query = $this->db->query($sql);

    // Get total
    $sql_total = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "manufacturer";
    if (!empty($where)) {
      $sql_total .= " WHERE " . implode(' AND ', $where);
    }
    $total_query = $this->db->query($sql_total);
    $total = $total_query->row['total'];

    $manufacturers_list = [];
    foreach ($query->rows as $manufacturer) {
      $manufacturers_list[] = [
        'manufacturer_id' => (int)$manufacturer['manufacturer_id'],
        'name' => $manufacturer['name'],
        'sort_order' => (int)($manufacturer['sort_order'] ?? 0),
        'image' => $manufacturer['image'] ?? ''
      ];
    }

    return [
      'success' => true,
      'total' => (int)$total,
      'page' => $page,
      'limit' => $limit,
      'manufacturers' => $manufacturers_list
    ];
  }

  public function getGetManufacturerSchema(): array {
    return [
      'name' => 'admin_get_manufacturer',
      'description' => 'Get detailed information about a specific manufacturer',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          ]
        ],
        'required' => ['manufacturer_id']
      ]
    ];
  }

  public function getManufacturer(array $args): array {
    if (empty($args['manufacturer_id'])) {
      return ['success' => false, 'error' => 'manufacturer_id is required'];
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");

    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Manufacturer not found'];
    }

    $manufacturer = $query->row;

    return [
      'success' => true,
      'manufacturer' => [
        'manufacturer_id' => (int)$manufacturer['manufacturer_id'],
        'name' => $manufacturer['name'],
        'sort_order' => (int)($manufacturer['sort_order'] ?? 0),
        'image' => $manufacturer['image'] ?? ''
      ]
    ];
  }

  public function getCreateManufacturerSchema(): array {
    return [
      'name' => 'admin_create_manufacturer',
      'description' => 'Create a new manufacturer',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'name' => [
            'type' => 'string',
            'description' => 'Manufacturer name (required)'
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Manufacturer image path'
          ]
        ],
        'required' => ['name']
      ]
    ];
  }

  public function createManufacturer(array $args): array {
    if (empty($args['name'])) {
      return ['success' => false, 'error' => 'name is required'];
    }

    try {
      $this->db->query("INSERT INTO " . DB_PREFIX . "manufacturer SET
        name = '" . $this->db->escape($args['name']) . "',
        sort_order = '" . (int)($args['sort_order'] ?? 0) . "',
        image = '" . $this->db->escape($args['image'] ?? '') . "'");

      $manufacturer_id = $this->db->getLastId();

      // Add to store
      $this->db->query("INSERT INTO " . DB_PREFIX . "manufacturer_to_store SET manufacturer_id = '" . (int)$manufacturer_id . "', store_id = '0'");

      return [
        'success' => true,
        'manufacturer_id' => $manufacturer_id,
        'message' => 'Manufacturer created successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getUpdateManufacturerSchema(): array {
    return [
      'name' => 'admin_update_manufacturer',
      'description' => 'Update an existing manufacturer',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Manufacturer ID to update (required)'
          ],
          'name' => [
            'type' => 'string',
            'description' => 'Manufacturer name'
          ],
          'sort_order' => [
            'type' => 'integer',
            'description' => 'Sort order'
          ],
          'image' => [
            'type' => 'string',
            'description' => 'Manufacturer image path'
          ]
        ],
        'required' => ['manufacturer_id']
      ]
    ];
  }

  public function updateManufacturer(array $args): array {
    if (empty($args['manufacturer_id'])) {
      return ['success' => false, 'error' => 'manufacturer_id is required'];
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Manufacturer not found'];
    }

    try {
      $updates = [];
      if (isset($args['name'])) $updates[] = "name = '" . $this->db->escape($args['name']) . "'";
      if (isset($args['sort_order'])) $updates[] = "sort_order = '" . (int)$args['sort_order'] . "'";
      if (isset($args['image'])) $updates[] = "image = '" . $this->db->escape($args['image']) . "'";

      if (!empty($updates)) {
        $this->db->query("UPDATE " . DB_PREFIX . "manufacturer SET " . implode(', ', $updates) . " WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
      }

      return [
        'success' => true,
        'manufacturer_id' => $manufacturer_id,
        'message' => 'Manufacturer updated successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  public function getDeleteManufacturerSchema(): array {
    return [
      'name' => 'admin_delete_manufacturer',
      'description' => 'Delete a manufacturer',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Manufacturer ID to delete'
          ]
        ],
        'required' => ['manufacturer_id']
      ]
    ];
  }

  public function deleteManufacturer(array $args): array {
    if (empty($args['manufacturer_id'])) {
      return ['success' => false, 'error' => 'manufacturer_id is required'];
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
    if (!$query->num_rows) {
      return ['success' => false, 'error' => 'Manufacturer not found'];
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "manufacturer_to_store WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");

      return [
        'success' => true,
        'message' => 'Manufacturer deleted successfully'
      ];
    } catch (\Exception $e) {
      return ['success' => false, 'error' => $e->getMessage()];
    }
  }

  // ==================== HELPER METHODS ====================

  private function getLanguages(): array {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "language WHERE status = '1' ORDER BY sort_order, name");
    return $query->rows;
  }

  private function getProducts(array $data): array {
    $sql = "SELECT p.product_id, pd.name, p.model, p.price, p.quantity, p.status, p.image
            FROM " . DB_PREFIX . "product p
            LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id)
            WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

    if (!empty($data['filter_name'])) {
      $sql .= " AND pd.name LIKE '%" . $this->db->escape($data['filter_name']) . "%'";
    }
    if (!empty($data['filter_model'])) {
      $sql .= " AND p.model LIKE '%" . $this->db->escape($data['filter_model']) . "%'";
    }
    if (isset($data['filter_status'])) {
      $sql .= " AND p.status = '" . (int)$data['filter_status'] . "'";
    }

    $sort = $data['sort'] ?? 'pd.name';
    $order = $data['order'] ?? 'ASC';
    $sql .= " ORDER BY " . $sort . " " . $order;

    $start = $data['start'] ?? 0;
    $limit = $data['limit'] ?? 20;
    $sql .= " LIMIT " . (int)$start . "," . (int)$limit;

    $query = $this->db->query($sql);
    return $query->rows;
  }

  private function getTotalProducts(array $data): int {
    $sql = "SELECT COUNT(*) AS total FROM " . DB_PREFIX . "product p
            LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id)
            WHERE pd.language_id = '" . (int)$this->config->get('config_language_id') . "'";

    if (!empty($data['filter_name'])) {
      $sql .= " AND pd.name LIKE '%" . $this->db->escape($data['filter_name']) . "%'";
    }
    if (!empty($data['filter_model'])) {
      $sql .= " AND p.model LIKE '%" . $this->db->escape($data['filter_model']) . "%'";
    }
    if (isset($data['filter_status'])) {
      $sql .= " AND p.status = '" . (int)$data['filter_status'] . "'";
    }

    $query = $this->db->query($sql);
    return (int)$query->row['total'];
  }

  private function getProductById(int $product_id): ?array {
    $query = $this->db->query("SELECT p.*, pd.name, pd.description, pd.tag, pd.meta_title, pd.meta_description, pd.meta_keyword
                               FROM " . DB_PREFIX . "product p
                               LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id)
                               WHERE p.product_id = '" . (int)$product_id . "'
                               AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
    return $query->num_rows ? $query->row : null;
  }

  private function getProductDescriptions(int $product_id): array {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_description WHERE product_id = '" . (int)$product_id . "'");
    $descriptions = [];
    foreach ($query->rows as $row) {
      $descriptions[$row['language_id']] = $row;
    }
    return $descriptions;
  }

  private function getProductCategories(int $product_id): array {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
    return $query->rows;
  }

  private function getCategoryDescriptions(int $category_id): array {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category_description WHERE category_id = '" . (int)$category_id . "'");
    $descriptions = [];
    foreach ($query->rows as $row) {
      $descriptions[$row['language_id']] = $row;
    }
    return $descriptions;
  }
}
