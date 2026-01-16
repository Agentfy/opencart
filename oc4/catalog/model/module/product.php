<?php
namespace Opencart\Catalog\Model\Extension\Agentfy\Module;

class Product extends \Opencart\System\Engine\Model {
  
  /**
   * Get schema and description for search_products tool
   * 
   * @return array
   */
  public function getSearchProductsSchema(): array {
    return [
      'name' => 'search_products',
      'description' => 'Search for products in the catalog',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'search' => [
            'type' => 'string',
            'description' => 'Search query (product name, model, SKU, etc.)'
          ],
          'category_id' => [
            'type' => 'integer',
            'description' => 'Filter by category ID'
          ],
          'manufacturer_id' => [
            'type' => 'integer',
            'description' => 'Filter by manufacturer ID'
          ],
          'sort' => [
            'type' => 'string',
            'description' => 'Sort field (pd.name, p.model, p.price, rating, p.sort_order, p.date_added)',
            'enum' => ['pd.name', 'p.model', 'p.quantity', 'p.price', 'rating', 'p.sort_order', 'p.date_added']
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
            'description' => 'Number of products per page'
          ]
        ]
      ]
    ];
  }
  
  /**
   * Get products data based on search parameters
   * 
   * @param array $arguments
   * @return array
   */
  public function getSearchProductsData(array $arguments): array {
    $this->load->model('catalog/product');
    
    $filter_data = [];
    
    if (!empty($arguments['search'])) {
      $filter_data['filter_search'] = $arguments['search'];
      $filter_data['filter_description'] = true;
    }
    
    if (!empty($arguments['category_id'])) {
      $filter_data['filter_category_id'] = (int)$arguments['category_id'];
      $filter_data['filter_sub_category'] = false;
    }
    
    if (!empty($arguments['manufacturer_id'])) {
      $filter_data['filter_manufacturer_id'] = (int)$arguments['manufacturer_id'];
    }
    
    if (!empty($arguments['sort'])) {
      $filter_data['sort'] = $arguments['sort'];
    }
    
    if (!empty($arguments['order'])) {
      $filter_data['order'] = $arguments['order'];
    }
    
    $page = !empty($arguments['page']) ? (int)$arguments['page'] : 1;
    $limit = !empty($arguments['limit']) ? (int)$arguments['limit'] : 20;
    
    if ($page < 1) {
      $page = 1;
    }
    
    $filter_data['start'] = ($page - 1) * $limit;
    $filter_data['limit'] = $limit;
    
    $products = $this->model_catalog_product->getProducts($filter_data);
    $total = $this->model_catalog_product->getTotalProducts($filter_data);
    
    $description_length = $this->config->get('config_product_description_length') ?: 200;
    $products_list = [];
    
    foreach ($products as $product) {
      $description = '';
      if (!empty($product['description'])) {
        $description = oc_substr(trim(strip_tags(html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'))), 0, $description_length) . '..';
      }
      
      $products_list[] = [
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'price' => (float)$product['price'],
        'special' => !empty($product['special']) ? (float)$product['special'] : null,
        'rating' => (int)$product['rating'],
        'reviews' => (int)($product['reviews'] ?? 0),
        'image' => $product['image'] ?? '',
        'description' => $description
      ];
    }
    
    return [
      'total' => $total,
      'page' => $page,
      'limit' => $limit,
      'products' => $products_list
    ];
  }
  
}

