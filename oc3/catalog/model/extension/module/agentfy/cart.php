<?php
class ModelExtensionModuleAgentfyCart extends Model {

  /**
   * Get schema and description for get_cart tool
   *
   * @return array
   */
  public function getCartSchema() {
    return [
      'name' => 'get_cart',
      'description' => 'Get current shopping cart contents',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'session_id' => [
            'type' => 'string',
            'description' => 'Session ID (optional, can be passed via query parameter or X-Session-Id header)'
          ]
        ]
      ]
    ];
  }

  /**
   * Get cart data
   *
   * @param array $arguments
   * @return array
   */
  public function getCartData($arguments) {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      session_id($arguments['session_id']);
      session_start();
    }

    $this->load->model('tool/image');

    $products = $this->cart->getProducts();
    $vouchers = isset($this->session->data['vouchers']) ? $this->session->data['vouchers'] : array();

    $cart_products = array();
    $cart_total = 0;

    foreach ($products as $product) {
      $image = '';
      if (!empty($product['image'])) {
        $image = $this->model_tool_image->resize(html_entity_decode($product['image'], ENT_QUOTES, 'UTF-8'), $this->config->get('theme_' . $this->config->get('config_theme') . '_image_cart_width'), $this->config->get('theme_' . $this->config->get('config_theme') . '_image_cart_height'));
      }

      $cart_products[] = array(
        'cart_id' => $product['cart_id'],
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'quantity' => (int)$product['quantity'],
        'price' => (float)$product['price'],
        'total' => (float)$product['total'],
        'image' => $image,
        'stock' => isset($product['stock']) ? $product['stock'] : true
      );

      $cart_total += (float)$product['total'];
    }

    $cart_vouchers = array();
    foreach ($vouchers as $voucher) {
      $cart_vouchers[] = array(
        'code' => $voucher['code'],
        'description' => $voucher['description'],
        'amount' => (float)$voucher['amount']
      );
      $cart_total += (float)$voucher['amount'];
    }

    return array(
      'products' => $cart_products,
      'vouchers' => $cart_vouchers,
      'total' => $cart_total,
      'session_id' => session_id()
    );
  }

  /**
   * Get schema and description for add_to_cart tool
   *
   * @return array
   */
  public function getAddToCartSchema() {
    return [
      'name' => 'add_to_cart',
      'description' => 'Add product to shopping cart',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'product_id' => [
            'type' => 'integer',
            'description' => 'Product ID to add'
          ],
          'quantity' => [
            'type' => 'integer',
            'description' => 'Quantity to add (default: 1)'
          ],
          'option' => [
            'type' => 'object',
            'description' => 'Product options (key: product_option_id, value: product_option_value_id)'
          ],
          'session_id' => [
            'type' => 'string',
            'description' => 'Session ID (optional, can be passed via query parameter or X-Session-Id header)'
          ]
        ],
        'required' => ['product_id']
      ]
    ];
  }

  /**
   * Add product to cart
   *
   * @param array $arguments
   * @return array
   */
  public function getAddToCartData($arguments) {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      session_id($arguments['session_id']);
      session_start();
    }

    $this->load->model('catalog/product');

    $product_id = !empty($arguments['product_id']) ? (int)$arguments['product_id'] : 0;
    $quantity = !empty($arguments['quantity']) ? (int)$arguments['quantity'] : 1;
    $option = !empty($arguments['option']) ? $arguments['option'] : array();

    if ($product_id <= 0) {
      return array(
        'success' => false,
        'error' => 'Product ID is required'
      );
    }

    $product_info = $this->model_catalog_product->getProduct($product_id);

    if (!$product_info) {
      return array(
        'success' => false,
        'error' => 'Product not found'
      );
    }

    // Validate options
    $product_options = $this->model_catalog_product->getProductOptions($product_id);
    $errors = array();

    foreach ($product_options as $product_option) {
      if ($product_option['required'] && empty($option[$product_option['product_option_id']])) {
        $errors[] = 'Option ' . $product_option['name'] . ' is required';
      }
    }

    if (!empty($errors)) {
      return array(
        'success' => false,
        'error' => implode(', ', $errors)
      );
    }

    // Add to cart
    $this->cart->add($product_id, $quantity, $option);

    return array(
      'success' => true,
      'message' => 'Product added to cart',
      'product_id' => $product_id,
      'quantity' => $quantity,
      'session_id' => session_id()
    );
  }

  /**
   * Get schema and description for update_cart tool
   *
   * @return array
   */
  public function getUpdateCartSchema() {
    return [
      'name' => 'update_cart',
      'description' => 'Update product quantity in shopping cart',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'cart_id' => [
            'type' => 'string',
            'description' => 'Cart item ID (key)'
          ],
          'quantity' => [
            'type' => 'integer',
            'description' => 'New quantity'
          ],
          'session_id' => [
            'type' => 'string',
            'description' => 'Session ID (optional, can be passed via query parameter or X-Session-Id header)'
          ]
        ],
        'required' => ['cart_id', 'quantity']
      ]
    ];
  }

  /**
   * Update cart item quantity
   *
   * @param array $arguments
   * @return array
   */
  public function getUpdateCartData($arguments) {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      session_id($arguments['session_id']);
      session_start();
    }

    $cart_id = !empty($arguments['cart_id']) ? $arguments['cart_id'] : '';
    $quantity = !empty($arguments['quantity']) ? (int)$arguments['quantity'] : 1;

    if (empty($cart_id)) {
      return array(
        'success' => false,
        'error' => 'Cart ID is required'
      );
    }

    if ($quantity < 1) {
      return array(
        'success' => false,
        'error' => 'Quantity must be at least 1'
      );
    }

    // Check if cart item exists
    $products = $this->cart->getProducts();
    $found = false;
    foreach ($products as $product) {
      if ($product['cart_id'] == $cart_id) {
        $found = true;
        break;
      }
    }

    if (!$found) {
      return array(
        'success' => false,
        'error' => 'Cart item not found'
      );
    }

    $this->cart->update($cart_id, $quantity);

    return array(
      'success' => true,
      'message' => 'Cart updated',
      'cart_id' => $cart_id,
      'quantity' => $quantity,
      'session_id' => session_id()
    );
  }

  /**
   * Get schema and description for remove_from_cart tool
   *
   * @return array
   */
  public function getRemoveFromCartSchema() {
    return [
      'name' => 'remove_from_cart',
      'description' => 'Remove product from shopping cart',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'cart_id' => [
            'type' => 'string',
            'description' => 'Cart item ID (key) to remove'
          ],
          'session_id' => [
            'type' => 'string',
            'description' => 'Session ID (optional, can be passed via query parameter or X-Session-Id header)'
          ]
        ],
        'required' => ['cart_id']
      ]
    ];
  }

  /**
   * Remove product from cart
   *
   * @param array $arguments
   * @return array
   */
  public function getRemoveFromCartData($arguments) {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      session_id($arguments['session_id']);
      session_start();
    }

    $cart_id = !empty($arguments['cart_id']) ? $arguments['cart_id'] : '';

    if (empty($cart_id)) {
      return array(
        'success' => false,
        'error' => 'Cart ID is required'
      );
    }

    // Check if cart item exists
    $products = $this->cart->getProducts();
    $found = false;
    foreach ($products as $product) {
      if ($product['cart_id'] == $cart_id) {
        $found = true;
        break;
      }
    }

    if (!$found) {
      return array(
        'success' => false,
        'error' => 'Cart item not found'
      );
    }

    $this->cart->remove($cart_id);

    return array(
      'success' => true,
      'message' => 'Product removed from cart',
      'cart_id' => $cart_id,
      'session_id' => session_id()
    );
  }
}
