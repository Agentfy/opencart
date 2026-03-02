<?php
class ModelExtensionModuleAgentfyProduct extends Model {

  /**
   * Get schema and description for search_products tool
   *
   * @return array
   */
  public function getSearchProductsSchema() {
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
  public function getSearchProductsData($arguments) {
    $this->load->model('catalog/product');

    $filter_data = array();

    if (!empty($arguments['search'])) {
      $filter_data['filter_name'] = $arguments['search'];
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

    $description_length = $this->config->get('config_product_description_length') ? $this->config->get('config_product_description_length') : 200;
    $products_list = array();

    foreach ($products as $product) {
      $description = '';
      if (!empty($product['description'])) {
        $description = utf8_substr(trim(strip_tags(html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'))), 0, $description_length) . '..';
      }

      $this->load->model('tool/image');
      if (!empty($product['image'])) {
        $image = $this->model_tool_image->resize($product['image'], $this->config->get('theme_' . $this->config->get('config_theme') . '_image_product_width'), $this->config->get('theme_' . $this->config->get('config_theme') . '_image_product_height'));
      } else {
        $image = $this->model_tool_image->resize('placeholder.png', $this->config->get('theme_' . $this->config->get('config_theme') . '_image_product_width'), $this->config->get('theme_' . $this->config->get('config_theme') . '_image_product_height'));
      }



    if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
        $price = $this->currency->format($this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
    } else {
        $price = false;
    }

    if (!is_null($product['special']) && (float)$product['special'] >= 0) {
        $special = $this->currency->format($this->tax->calculate($product['special'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
        $tax_price = (float)$product['special'];
    } else {
        $special = false;
        $tax_price = (float)$product['price'];
    }

    if ($this->config->get('config_tax')) {
        $tax = $this->currency->format($tax_price, $this->session->data['currency']);
    } else {
        $tax = false;
    }


      $products_list[] = array(
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'description' => utf8_substr(trim(strip_tags(html_entity_decode($product['description'], ENT_QUOTES, 'UTF-8'))), 0, $this->config->get('theme_' . $this->config->get('config_theme') . '_product_description_length')) . '..',
        'price'       => $price,
        'special'     => $special,
        'tax'         => $tax,
        'minimum'     => $product['minimum'] > 0 ? $product['minimum'] : 1,
        'rating'      => $product['rating'],
        'reviews' => (int)(isset($product['reviews']) ? $product['reviews'] : 0),
        'href'        => str_replace('&amp;', '&', $this->url->link('product/product', 'product_id=' . $product['product_id'])),
        'image' => $image,
        'description' => $description
      );
    }

    return array(
      'total' => $total,
      'page' => $page,
      'limit' => $limit,
      'products' => $products_list
    );
  }
}
