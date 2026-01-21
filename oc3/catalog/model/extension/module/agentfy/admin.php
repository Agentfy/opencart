<?php
class ModelExtensionModuleAgentfyAdmin extends Model {

  /**
   * Get all available admin tools schemas
   *
   * @return array
   */
  public function getAllToolsSchemas() {
    return array(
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
    );
  }

  // ==================== PRODUCTS ====================

  public function getListProductsSchema() {
    return array(
      'name' => 'admin_list_products',
      'description' => 'Get list of products from admin catalog with filtering options',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'filter_name' => array(
            'type' => 'string',
            'description' => 'Filter by product name'
          ),
          'filter_model' => array(
            'type' => 'string',
            'description' => 'Filter by product model/SKU'
          ),
          'filter_status' => array(
            'type' => 'integer',
            'description' => 'Filter by status (0 = disabled, 1 = enabled)',
            'enum' => array(0, 1)
          ),
          'sort' => array(
            'type' => 'string',
            'description' => 'Sort field',
            'enum' => array('pd.name', 'p.model', 'p.price', 'p.quantity', 'p.status', 'p.sort_order')
          ),
          'order' => array(
            'type' => 'string',
            'description' => 'Sort order',
            'enum' => array('ASC', 'DESC')
          ),
          'page' => array(
            'type' => 'integer',
            'description' => 'Page number (starts from 1)'
          ),
          'limit' => array(
            'type' => 'integer',
            'description' => 'Number of products per page (max 100)'
          )
        )
      )
    );
  }

  public function listProducts($args) {
    $filter_data = array(
      'start' => 0,
      'limit' => 20
    );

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

    $products_list = array();
    foreach ($products as $product) {
      $products_list[] = array(
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'price' => (float)$product['price'],
        'quantity' => (int)$product['quantity'],
        'status' => (int)$product['status'],
        'image' => isset($product['image']) ? $product['image'] : ''
      );
    }

    return array(
      'success' => true,
      'total' => $total,
      'page' => $page,
      'limit' => $limit,
      'products' => $products_list
    );
  }

  public function getGetProductSchema() {
    return array(
      'name' => 'admin_get_product',
      'description' => 'Get detailed information about a specific product',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'product_id' => array(
            'type' => 'integer',
            'description' => 'Product ID'
          )
        ),
        'required' => array('product_id')
      )
    );
  }

  public function getProduct($args) {
    if (empty($args['product_id'])) {
      return array('success' => false, 'error' => 'product_id is required');
    }

    $product_id = (int)$args['product_id'];
    $product = $this->getProductById($product_id);

    if (!$product) {
      return array('success' => false, 'error' => 'Product not found');
    }

    $descriptions = $this->getProductDescriptions($product_id);
    $categories = $this->getProductCategories($product_id);

    return array(
      'success' => true,
      'product' => array(
        'product_id' => (int)$product['product_id'],
        'name' => isset($product['name']) ? $product['name'] : '',
        'model' => $product['model'],
        'sku' => isset($product['sku']) ? $product['sku'] : '',
        'price' => (float)$product['price'],
        'quantity' => (int)$product['quantity'],
        'status' => (int)$product['status'],
        'image' => isset($product['image']) ? $product['image'] : '',
        'manufacturer_id' => (int)(isset($product['manufacturer_id']) ? $product['manufacturer_id'] : 0),
        'weight' => (float)(isset($product['weight']) ? $product['weight'] : 0),
        'length' => (float)(isset($product['length']) ? $product['length'] : 0),
        'width' => (float)(isset($product['width']) ? $product['width'] : 0),
        'height' => (float)(isset($product['height']) ? $product['height'] : 0),
        'sort_order' => (int)(isset($product['sort_order']) ? $product['sort_order'] : 0),
        'descriptions' => $descriptions,
        'categories' => array_map(function($cat) { return $cat['category_id']; }, $categories)
      )
    );
  }

  public function getCreateProductSchema() {
    return array(
      'name' => 'admin_create_product',
      'description' => 'Create a new product in the catalog',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'model' => array(
            'type' => 'string',
            'description' => 'Product model/SKU (required)'
          ),
          'name' => array(
            'type' => 'object',
            'description' => 'Product names by language_id, e.g. {"1": "Product Name"}'
          ),
          'description' => array(
            'type' => 'object',
            'description' => 'Product descriptions by language_id'
          ),
          'meta_title' => array(
            'type' => 'object',
            'description' => 'Meta titles by language_id'
          ),
          'meta_description' => array(
            'type' => 'object',
            'description' => 'Meta descriptions by language_id'
          ),
          'meta_keyword' => array(
            'type' => 'object',
            'description' => 'Meta keywords by language_id'
          ),
          'tag' => array(
            'type' => 'object',
            'description' => 'Product tags by language_id'
          ),
          'price' => array(
            'type' => 'number',
            'description' => 'Product price'
          ),
          'quantity' => array(
            'type' => 'integer',
            'description' => 'Stock quantity'
          ),
          'status' => array(
            'type' => 'integer',
            'description' => 'Product status (0 = disabled, 1 = enabled)',
            'enum' => array(0, 1)
          ),
          'manufacturer_id' => array(
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          ),
          'categories' => array(
            'type' => 'array',
            'description' => 'Array of category IDs',
            'items' => array('type' => 'integer')
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Main image path (relative to image folder)'
          ),
          'weight' => array(
            'type' => 'number',
            'description' => 'Product weight'
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          ),
          'sku' => array(
            'type' => 'string',
            'description' => 'SKU code'
          ),
          'minimum' => array(
            'type' => 'integer',
            'description' => 'Minimum quantity for order'
          ),
          'subtract' => array(
            'type' => 'integer',
            'description' => 'Subtract stock (0 = no, 1 = yes)',
            'enum' => array(0, 1)
          ),
          'stock_status_id' => array(
            'type' => 'integer',
            'description' => 'Stock status ID when out of stock'
          ),
          'tax_class_id' => array(
            'type' => 'integer',
            'description' => 'Tax class ID'
          )
        ),
        'required' => array('model', 'name')
      )
    );
  }

  public function createProduct($args) {
    if (empty($args['model'])) {
      return array('success' => false, 'error' => 'model is required');
    }
    if (empty($args['name'])) {
      return array('success' => false, 'error' => 'name is required');
    }

    $languages = $this->getLanguages();
    $default_language_id = $this->config->get('config_language_id');

    try {
      // Insert main product
      $this->db->query("INSERT INTO " . DB_PREFIX . "product SET
        model = '" . $this->db->escape($args['model']) . "',
        sku = '" . $this->db->escape(isset($args['sku']) ? $args['sku'] : '') . "',
        upc = '',
        ean = '',
        jan = '',
        isbn = '',
        mpn = '',
        location = '',
        quantity = '" . (int)(isset($args['quantity']) ? $args['quantity'] : 0) . "',
        minimum = '" . (int)(isset($args['minimum']) ? $args['minimum'] : 1) . "',
        subtract = '" . (int)(isset($args['subtract']) ? $args['subtract'] : 1) . "',
        stock_status_id = '" . (int)(isset($args['stock_status_id']) ? $args['stock_status_id'] : $this->config->get('config_stock_status_id')) . "',
        date_available = '" . $this->db->escape(date('Y-m-d')) . "',
        manufacturer_id = '" . (int)(isset($args['manufacturer_id']) ? $args['manufacturer_id'] : 0) . "',
        shipping = '1',
        price = '" . (float)(isset($args['price']) ? $args['price'] : 0) . "',
        points = '0',
        weight = '" . (float)(isset($args['weight']) ? $args['weight'] : 0) . "',
        weight_class_id = '" . (int)$this->config->get('config_weight_class_id') . "',
        length = '" . (float)(isset($args['length']) ? $args['length'] : 0) . "',
        width = '" . (float)(isset($args['width']) ? $args['width'] : 0) . "',
        height = '" . (float)(isset($args['height']) ? $args['height'] : 0) . "',
        length_class_id = '" . (int)$this->config->get('config_length_class_id') . "',
        status = '" . (int)(isset($args['status']) ? $args['status'] : 1) . "',
        tax_class_id = '" . (int)(isset($args['tax_class_id']) ? $args['tax_class_id'] : 0) . "',
        sort_order = '" . (int)(isset($args['sort_order']) ? $args['sort_order'] : 0) . "',
        image = '" . $this->db->escape(isset($args['image']) ? $args['image'] : '') . "',
        date_added = NOW(),
        date_modified = NOW()");

      $product_id = $this->db->getLastId();

      // Insert descriptions for each language
      foreach ($languages as $language) {
        $lang_id = $language['language_id'];
        $name = isset($args['name'][$lang_id]) ? $args['name'][$lang_id] : (isset($args['name'][$default_language_id]) ? $args['name'][$default_language_id] : '');
        $description = isset($args['description'][$lang_id]) ? $args['description'][$lang_id] : (isset($args['description'][$default_language_id]) ? $args['description'][$default_language_id] : '');
        $meta_title = isset($args['meta_title'][$lang_id]) ? $args['meta_title'][$lang_id] : (isset($args['meta_title'][$default_language_id]) ? $args['meta_title'][$default_language_id] : $name);
        $meta_description = isset($args['meta_description'][$lang_id]) ? $args['meta_description'][$lang_id] : (isset($args['meta_description'][$default_language_id]) ? $args['meta_description'][$default_language_id] : '');
        $meta_keyword = isset($args['meta_keyword'][$lang_id]) ? $args['meta_keyword'][$lang_id] : (isset($args['meta_keyword'][$default_language_id]) ? $args['meta_keyword'][$default_language_id] : '');
        $tag = isset($args['tag'][$lang_id]) ? $args['tag'][$lang_id] : (isset($args['tag'][$default_language_id]) ? $args['tag'][$default_language_id] : '');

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

      return array(
        'success' => true,
        'product_id' => $product_id,
        'message' => 'Product created successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getUpdateProductSchema() {
    return array(
      'name' => 'admin_update_product',
      'description' => 'Update an existing product',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'product_id' => array(
            'type' => 'integer',
            'description' => 'Product ID to update (required)'
          ),
          'model' => array(
            'type' => 'string',
            'description' => 'Product model/SKU'
          ),
          'name' => array(
            'type' => 'object',
            'description' => 'Product names by language_id'
          ),
          'description' => array(
            'type' => 'object',
            'description' => 'Product descriptions by language_id'
          ),
          'meta_title' => array(
            'type' => 'object',
            'description' => 'Meta titles by language_id'
          ),
          'price' => array(
            'type' => 'number',
            'description' => 'Product price'
          ),
          'quantity' => array(
            'type' => 'integer',
            'description' => 'Stock quantity'
          ),
          'status' => array(
            'type' => 'integer',
            'description' => 'Product status (0 = disabled, 1 = enabled)',
            'enum' => array(0, 1)
          ),
          'manufacturer_id' => array(
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          ),
          'categories' => array(
            'type' => 'array',
            'description' => 'Array of category IDs',
            'items' => array('type' => 'integer')
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Main image path'
          ),
          'weight' => array(
            'type' => 'number',
            'description' => 'Product weight'
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          )
        ),
        'required' => array('product_id')
      )
    );
  }

  public function updateProduct($args) {
    if (empty($args['product_id'])) {
      return array('success' => false, 'error' => 'product_id is required');
    }

    $product_id = (int)$args['product_id'];
    $existing = $this->getProductById($product_id);

    if (!$existing) {
      return array('success' => false, 'error' => 'Product not found');
    }

    try {
      // Build update query
      $updates = array();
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
          $desc_updates = array();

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

      return array(
        'success' => true,
        'product_id' => $product_id,
        'message' => 'Product updated successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getDeleteProductSchema() {
    return array(
      'name' => 'admin_delete_product',
      'description' => 'Delete a product from the catalog',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'product_id' => array(
            'type' => 'integer',
            'description' => 'Product ID to delete'
          )
        ),
        'required' => array('product_id')
      )
    );
  }

  public function deleteProduct($args) {
    if (empty($args['product_id'])) {
      return array('success' => false, 'error' => 'product_id is required');
    }

    $product_id = (int)$args['product_id'];
    $existing = $this->getProductById($product_id);

    if (!$existing) {
      return array('success' => false, 'error' => 'Product not found');
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "product WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_description WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_store WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_image WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_special WHERE product_id = '" . (int)$product_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_discount WHERE product_id = '" . (int)$product_id . "'");

      return array(
        'success' => true,
        'message' => 'Product deleted successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  // ==================== CATEGORIES ====================

  public function getListCategoriesSchema() {
    return array(
      'name' => 'admin_list_categories',
      'description' => 'Get list of categories from admin catalog',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'filter_name' => array(
            'type' => 'string',
            'description' => 'Filter by category name'
          ),
          'filter_status' => array(
            'type' => 'integer',
            'description' => 'Filter by status (0 = disabled, 1 = enabled)',
            'enum' => array(0, 1)
          ),
          'page' => array(
            'type' => 'integer',
            'description' => 'Page number'
          ),
          'limit' => array(
            'type' => 'integer',
            'description' => 'Items per page (max 100)'
          )
        )
      )
    );
  }

  public function listCategories($args) {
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

    $categories_list = array();
    foreach ($query->rows as $category) {
      $categories_list[] = array(
        'category_id' => (int)$category['category_id'],
        'name' => $category['name'],
        'parent_id' => (int)$category['parent_id'],
        'sort_order' => (int)$category['sort_order'],
        'status' => (int)$category['status'],
        'image' => isset($category['image']) ? $category['image'] : ''
      );
    }

    return array(
      'success' => true,
      'total' => (int)$total,
      'page' => $page,
      'limit' => $limit,
      'categories' => $categories_list
    );
  }

  public function getGetCategorySchema() {
    return array(
      'name' => 'admin_get_category',
      'description' => 'Get detailed information about a specific category',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'category_id' => array(
            'type' => 'integer',
            'description' => 'Category ID'
          )
        ),
        'required' => array('category_id')
      )
    );
  }

  public function getCategory($args) {
    if (empty($args['category_id'])) {
      return array('success' => false, 'error' => 'category_id is required');
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");

    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Category not found');
    }

    $category = $query->row;
    $descriptions = $this->getCategoryDescriptions($category_id);

    return array(
      'success' => true,
      'category' => array(
        'category_id' => (int)$category['category_id'],
        'parent_id' => (int)$category['parent_id'],
        'sort_order' => (int)$category['sort_order'],
        'status' => (int)$category['status'],
        'image' => isset($category['image']) ? $category['image'] : '',
        'descriptions' => $descriptions
      )
    );
  }

  public function getCreateCategorySchema() {
    return array(
      'name' => 'admin_create_category',
      'description' => 'Create a new category',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'name' => array(
            'type' => 'object',
            'description' => 'Category names by language_id, e.g. {"1": "Category Name"}'
          ),
          'description' => array(
            'type' => 'object',
            'description' => 'Category descriptions by language_id'
          ),
          'meta_title' => array(
            'type' => 'object',
            'description' => 'Meta titles by language_id'
          ),
          'parent_id' => array(
            'type' => 'integer',
            'description' => 'Parent category ID (0 for root category)'
          ),
          'status' => array(
            'type' => 'integer',
            'description' => 'Category status (0 = disabled, 1 = enabled)',
            'enum' => array(0, 1)
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Category image path'
          ),
          'top' => array(
            'type' => 'integer',
            'description' => 'Show in top menu (0 = no, 1 = yes)',
            'enum' => array(0, 1)
          ),
          'column' => array(
            'type' => 'integer',
            'description' => 'Number of columns in category page'
          )
        ),
        'required' => array('name')
      )
    );
  }

  public function createCategory($args) {
    if (empty($args['name'])) {
      return array('success' => false, 'error' => 'name is required');
    }

    $languages = $this->getLanguages();
    $default_language_id = $this->config->get('config_language_id');

    try {
      $this->db->query("INSERT INTO " . DB_PREFIX . "category SET
        parent_id = '" . (int)(isset($args['parent_id']) ? $args['parent_id'] : 0) . "',
        `top` = '" . (int)(isset($args['top']) ? $args['top'] : 0) . "',
        `column` = '" . (int)(isset($args['column']) ? $args['column'] : 1) . "',
        sort_order = '" . (int)(isset($args['sort_order']) ? $args['sort_order'] : 0) . "',
        status = '" . (int)(isset($args['status']) ? $args['status'] : 1) . "',
        image = '" . $this->db->escape(isset($args['image']) ? $args['image'] : '') . "',
        date_added = NOW(),
        date_modified = NOW()");

      $category_id = $this->db->getLastId();

      foreach ($languages as $language) {
        $lang_id = $language['language_id'];
        $name = isset($args['name'][$lang_id]) ? $args['name'][$lang_id] : (isset($args['name'][$default_language_id]) ? $args['name'][$default_language_id] : '');
        $description = isset($args['description'][$lang_id]) ? $args['description'][$lang_id] : (isset($args['description'][$default_language_id]) ? $args['description'][$default_language_id] : '');
        $meta_title = isset($args['meta_title'][$lang_id]) ? $args['meta_title'][$lang_id] : (isset($args['meta_title'][$default_language_id]) ? $args['meta_title'][$default_language_id] : $name);
        $meta_description = isset($args['meta_description'][$lang_id]) ? $args['meta_description'][$lang_id] : (isset($args['meta_description'][$default_language_id]) ? $args['meta_description'][$default_language_id] : '');
        $meta_keyword = isset($args['meta_keyword'][$lang_id]) ? $args['meta_keyword'][$lang_id] : (isset($args['meta_keyword'][$default_language_id]) ? $args['meta_keyword'][$default_language_id] : '');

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
      $parent_id = (int)(isset($args['parent_id']) ? $args['parent_id'] : 0);
      $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category_path WHERE category_id = '" . (int)$parent_id . "' ORDER BY level ASC");
      foreach ($query->rows as $result) {
        $this->db->query("INSERT INTO " . DB_PREFIX . "category_path SET category_id = '" . (int)$category_id . "', path_id = '" . (int)$result['path_id'] . "', level = '" . (int)$level . "'");
        $level++;
      }
      $this->db->query("INSERT INTO " . DB_PREFIX . "category_path SET category_id = '" . (int)$category_id . "', path_id = '" . (int)$category_id . "', level = '" . (int)$level . "'");

      return array(
        'success' => true,
        'category_id' => $category_id,
        'message' => 'Category created successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getUpdateCategorySchema() {
    return array(
      'name' => 'admin_update_category',
      'description' => 'Update an existing category',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'category_id' => array(
            'type' => 'integer',
            'description' => 'Category ID to update (required)'
          ),
          'name' => array(
            'type' => 'object',
            'description' => 'Category names by language_id'
          ),
          'description' => array(
            'type' => 'object',
            'description' => 'Category descriptions by language_id'
          ),
          'meta_title' => array(
            'type' => 'object',
            'description' => 'Meta titles by language_id'
          ),
          'parent_id' => array(
            'type' => 'integer',
            'description' => 'Parent category ID'
          ),
          'status' => array(
            'type' => 'integer',
            'description' => 'Category status',
            'enum' => array(0, 1)
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Category image path'
          )
        ),
        'required' => array('category_id')
      )
    );
  }

  public function updateCategory($args) {
    if (empty($args['category_id'])) {
      return array('success' => false, 'error' => 'category_id is required');
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Category not found');
    }

    try {
      $updates = array();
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
          $desc_updates = array();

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

      return array(
        'success' => true,
        'category_id' => $category_id,
        'message' => 'Category updated successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getDeleteCategorySchema() {
    return array(
      'name' => 'admin_delete_category',
      'description' => 'Delete a category',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'category_id' => array(
            'type' => 'integer',
            'description' => 'Category ID to delete'
          )
        ),
        'required' => array('category_id')
      )
    );
  }

  public function deleteCategory($args) {
    if (empty($args['category_id'])) {
      return array('success' => false, 'error' => 'category_id is required');
    }

    $category_id = (int)$args['category_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Category not found');
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "category WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_description WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_to_store WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "category_path WHERE category_id = '" . (int)$category_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "product_to_category WHERE category_id = '" . (int)$category_id . "'");

      return array(
        'success' => true,
        'message' => 'Category deleted successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  // ==================== MANUFACTURERS ====================

  public function getListManufacturersSchema() {
    return array(
      'name' => 'admin_list_manufacturers',
      'description' => 'Get list of manufacturers',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'filter_name' => array(
            'type' => 'string',
            'description' => 'Filter by manufacturer name'
          ),
          'page' => array(
            'type' => 'integer',
            'description' => 'Page number'
          ),
          'limit' => array(
            'type' => 'integer',
            'description' => 'Items per page (max 100)'
          )
        )
      )
    );
  }

  public function listManufacturers($args) {
    $page = !empty($args['page']) ? max(1, (int)$args['page']) : 1;
    $limit = !empty($args['limit']) ? min(100, max(1, (int)$args['limit'])) : 20;
    $start = ($page - 1) * $limit;

    $sql = "SELECT * FROM " . DB_PREFIX . "manufacturer";
    $where = array();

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

    $manufacturers_list = array();
    foreach ($query->rows as $manufacturer) {
      $manufacturers_list[] = array(
        'manufacturer_id' => (int)$manufacturer['manufacturer_id'],
        'name' => $manufacturer['name'],
        'sort_order' => (int)(isset($manufacturer['sort_order']) ? $manufacturer['sort_order'] : 0),
        'image' => isset($manufacturer['image']) ? $manufacturer['image'] : ''
      );
    }

    return array(
      'success' => true,
      'total' => (int)$total,
      'page' => $page,
      'limit' => $limit,
      'manufacturers' => $manufacturers_list
    );
  }

  public function getGetManufacturerSchema() {
    return array(
      'name' => 'admin_get_manufacturer',
      'description' => 'Get detailed information about a specific manufacturer',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'manufacturer_id' => array(
            'type' => 'integer',
            'description' => 'Manufacturer ID'
          )
        ),
        'required' => array('manufacturer_id')
      )
    );
  }

  public function getManufacturer($args) {
    if (empty($args['manufacturer_id'])) {
      return array('success' => false, 'error' => 'manufacturer_id is required');
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");

    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Manufacturer not found');
    }

    $manufacturer = $query->row;

    return array(
      'success' => true,
      'manufacturer' => array(
        'manufacturer_id' => (int)$manufacturer['manufacturer_id'],
        'name' => $manufacturer['name'],
        'sort_order' => (int)(isset($manufacturer['sort_order']) ? $manufacturer['sort_order'] : 0),
        'image' => isset($manufacturer['image']) ? $manufacturer['image'] : ''
      )
    );
  }

  public function getCreateManufacturerSchema() {
    return array(
      'name' => 'admin_create_manufacturer',
      'description' => 'Create a new manufacturer',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'name' => array(
            'type' => 'string',
            'description' => 'Manufacturer name (required)'
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Manufacturer image path'
          )
        ),
        'required' => array('name')
      )
    );
  }

  public function createManufacturer($args) {
    if (empty($args['name'])) {
      return array('success' => false, 'error' => 'name is required');
    }

    try {
      $this->db->query("INSERT INTO " . DB_PREFIX . "manufacturer SET
        name = '" . $this->db->escape($args['name']) . "',
        sort_order = '" . (int)(isset($args['sort_order']) ? $args['sort_order'] : 0) . "',
        image = '" . $this->db->escape(isset($args['image']) ? $args['image'] : '') . "'");

      $manufacturer_id = $this->db->getLastId();

      // Add to store
      $this->db->query("INSERT INTO " . DB_PREFIX . "manufacturer_to_store SET manufacturer_id = '" . (int)$manufacturer_id . "', store_id = '0'");

      return array(
        'success' => true,
        'manufacturer_id' => $manufacturer_id,
        'message' => 'Manufacturer created successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getUpdateManufacturerSchema() {
    return array(
      'name' => 'admin_update_manufacturer',
      'description' => 'Update an existing manufacturer',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'manufacturer_id' => array(
            'type' => 'integer',
            'description' => 'Manufacturer ID to update (required)'
          ),
          'name' => array(
            'type' => 'string',
            'description' => 'Manufacturer name'
          ),
          'sort_order' => array(
            'type' => 'integer',
            'description' => 'Sort order'
          ),
          'image' => array(
            'type' => 'string',
            'description' => 'Manufacturer image path'
          )
        ),
        'required' => array('manufacturer_id')
      )
    );
  }

  public function updateManufacturer($args) {
    if (empty($args['manufacturer_id'])) {
      return array('success' => false, 'error' => 'manufacturer_id is required');
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Manufacturer not found');
    }

    try {
      $updates = array();
      if (isset($args['name'])) $updates[] = "name = '" . $this->db->escape($args['name']) . "'";
      if (isset($args['sort_order'])) $updates[] = "sort_order = '" . (int)$args['sort_order'] . "'";
      if (isset($args['image'])) $updates[] = "image = '" . $this->db->escape($args['image']) . "'";

      if (!empty($updates)) {
        $this->db->query("UPDATE " . DB_PREFIX . "manufacturer SET " . implode(', ', $updates) . " WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
      }

      return array(
        'success' => true,
        'manufacturer_id' => $manufacturer_id,
        'message' => 'Manufacturer updated successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  public function getDeleteManufacturerSchema() {
    return array(
      'name' => 'admin_delete_manufacturer',
      'description' => 'Delete a manufacturer',
      'inputSchema' => array(
        'type' => 'object',
        'properties' => array(
          'manufacturer_id' => array(
            'type' => 'integer',
            'description' => 'Manufacturer ID to delete'
          )
        ),
        'required' => array('manufacturer_id')
      )
    );
  }

  public function deleteManufacturer($args) {
    if (empty($args['manufacturer_id'])) {
      return array('success' => false, 'error' => 'manufacturer_id is required');
    }

    $manufacturer_id = (int)$args['manufacturer_id'];

    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
    if (!$query->num_rows) {
      return array('success' => false, 'error' => 'Manufacturer not found');
    }

    try {
      $this->db->query("DELETE FROM " . DB_PREFIX . "manufacturer WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");
      $this->db->query("DELETE FROM " . DB_PREFIX . "manufacturer_to_store WHERE manufacturer_id = '" . (int)$manufacturer_id . "'");

      return array(
        'success' => true,
        'message' => 'Manufacturer deleted successfully'
      );
    } catch (Exception $e) {
      return array('success' => false, 'error' => $e->getMessage());
    }
  }

  // ==================== HELPER METHODS ====================

  private function getLanguages() {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "language WHERE status = '1' ORDER BY sort_order, name");
    return $query->rows;
  }

  private function getProducts($data) {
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

    $sort = isset($data['sort']) ? $data['sort'] : 'pd.name';
    $order = isset($data['order']) ? $data['order'] : 'ASC';
    $sql .= " ORDER BY " . $sort . " " . $order;

    $start = isset($data['start']) ? $data['start'] : 0;
    $limit = isset($data['limit']) ? $data['limit'] : 20;
    $sql .= " LIMIT " . (int)$start . "," . (int)$limit;

    $query = $this->db->query($sql);
    return $query->rows;
  }

  private function getTotalProducts($data) {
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

  private function getProductById($product_id) {
    $query = $this->db->query("SELECT p.*, pd.name, pd.description, pd.tag, pd.meta_title, pd.meta_description, pd.meta_keyword
                               FROM " . DB_PREFIX . "product p
                               LEFT JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id)
                               WHERE p.product_id = '" . (int)$product_id . "'
                               AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "'");
    return $query->num_rows ? $query->row : null;
  }

  private function getProductDescriptions($product_id) {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_description WHERE product_id = '" . (int)$product_id . "'");
    $descriptions = array();
    foreach ($query->rows as $row) {
      $descriptions[$row['language_id']] = $row;
    }
    return $descriptions;
  }

  private function getProductCategories($product_id) {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "product_to_category WHERE product_id = '" . (int)$product_id . "'");
    return $query->rows;
  }

  private function getCategoryDescriptions($category_id) {
    $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "category_description WHERE category_id = '" . (int)$category_id . "'");
    $descriptions = array();
    foreach ($query->rows as $row) {
      $descriptions[$row['language_id']] = $row;
    }
    return $descriptions;
  }
}
