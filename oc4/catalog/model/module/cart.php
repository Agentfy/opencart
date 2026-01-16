<?php
namespace Opencart\Catalog\Model\Extension\Agentfy\Module;

class Cart extends \Opencart\System\Engine\Model {
  
  /**
   * Get schema and description for get_cart tool
   * 
   * @return array
   */
  public function getCartSchema(): array {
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
  public function getCartData(array $arguments): array {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      $this->session->start($arguments['session_id']);
    }
    
    $this->load->model('checkout/cart');
    $this->load->model('tool/image');
    
    $products = $this->model_checkout_cart->getProducts();
    $vouchers = $this->model_checkout_cart->getVouchers();
    
    $cart_products = [];
    $cart_total = 0;
    
    foreach ($products as $product) {
      $image = '';
      if (!empty($product['image'])) {
        $image = $this->model_tool_image->resize(html_entity_decode($product['image'], ENT_QUOTES, 'UTF-8'), $this->config->get('config_image_cart_width'), $this->config->get('config_image_cart_height'));
      }
      
      $cart_products[] = [
        'cart_id' => $product['cart_id'],
        'product_id' => (int)$product['product_id'],
        'name' => $product['name'],
        'model' => $product['model'],
        'quantity' => (int)$product['quantity'],
        'price' => (float)$product['price'],
        'total' => (float)$product['total'],
        'image' => $image,
        'stock' => $product['stock'] ?? true
      ];
      
      $cart_total += (float)$product['total'];
    }
    
    $cart_vouchers = [];
    foreach ($vouchers as $voucher) {
      $cart_vouchers[] = [
        'code' => $voucher['code'],
        'description' => $voucher['description'],
        'amount' => (float)$voucher['amount']
      ];
      $cart_total += (float)$voucher['amount'];
    }
    
    return [
      'products' => $cart_products,
      'vouchers' => $cart_vouchers,
      'total' => $cart_total,
      'session_id' => $this->session->getId()
    ];
  }
  
  /**
   * Get schema and description for add_to_cart tool
   * 
   * @return array
   */
  public function getAddToCartSchema(): array {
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
          'subscription_plan_id' => [
            'type' => 'integer',
            'description' => 'Subscription plan ID (optional)'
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
  public function getAddToCartData(array $arguments): array {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      $this->session->start($arguments['session_id']);
    }
    
    $this->load->model('catalog/product');
    
    $product_id = !empty($arguments['product_id']) ? (int)$arguments['product_id'] : 0;
    $quantity = !empty($arguments['quantity']) ? (int)$arguments['quantity'] : 1;
    $option = !empty($arguments['option']) ? $arguments['option'] : [];
    $subscription_plan_id = !empty($arguments['subscription_plan_id']) ? (int)$arguments['subscription_plan_id'] : 0;
    
    if ($product_id <= 0) {
      return [
        'success' => false,
        'error' => 'Product ID is required'
      ];
    }
    
    $product_info = $this->model_catalog_product->getProduct($product_id);
    
    if (!$product_info) {
      return [
        'success' => false,
        'error' => 'Product not found'
      ];
    }
    
    // If variant get master product
    if (!empty($product_info['master_id'])) {
      $product_id = (int)$product_info['master_id'];
    }
    
    // Merge variant code with options
    if (!empty($product_info['variant'])) {
      $override = !empty($product_info['override']['variant']) ? $product_info['override']['variant'] : [];
      foreach ($product_info['variant'] as $key => $value) {
        if (array_key_exists($key, $override)) {
          $option[$key] = $value;
        }
      }
    }
    
    // Validate options
    $product_options = $this->model_catalog_product->getOptions($product_id);
    $errors = [];
    
    foreach ($product_options as $product_option) {
      if ($product_option['required'] && empty($option[$product_option['product_option_id']])) {
        $errors[] = 'Option ' . $product_option['name'] . ' is required';
      }
    }
    
    if (!empty($errors)) {
      return [
        'success' => false,
        'error' => implode(', ', $errors)
      ];
    }
    
    // Validate subscription if provided
    if ($subscription_plan_id > 0) {
      $subscriptions = $this->model_catalog_product->getSubscriptions($product_id);
      if ($subscriptions) {
        $subscription_plan_ids = [];
        foreach ($subscriptions as $subscription) {
          $subscription_plan_ids[] = $subscription['subscription_plan_id'];
        }
        if (!in_array($subscription_plan_id, $subscription_plan_ids)) {
          return [
            'success' => false,
            'error' => 'Invalid subscription plan'
          ];
        }
      }
    }
    
    // Add to cart
    $this->cart->add($product_id, $quantity, $option, $subscription_plan_id);
    
    return [
      'success' => true,
      'message' => 'Product added to cart',
      'product_id' => $product_id,
      'quantity' => $quantity,
      'session_id' => $this->session->getId()
    ];
  }
  
  /**
   * Get schema and description for update_cart tool
   * 
   * @return array
   */
  public function getUpdateCartSchema(): array {
    return [
      'name' => 'update_cart',
      'description' => 'Update product quantity in shopping cart',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'cart_id' => [
            'type' => 'integer',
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
  public function getUpdateCartData(array $arguments): array {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      $this->session->start($arguments['session_id']);
    }
    
    $cart_id = !empty($arguments['cart_id']) ? (int)$arguments['cart_id'] : 0;
    $quantity = !empty($arguments['quantity']) ? (int)$arguments['quantity'] : 1;
    
    if ($cart_id <= 0) {
      return [
        'success' => false,
        'error' => 'Cart ID is required'
      ];
    }
    
    if ($quantity < 1) {
      return [
        'success' => false,
        'error' => 'Quantity must be at least 1'
      ];
    }
    
    if (!$this->cart->has($cart_id)) {
      return [
        'success' => false,
        'error' => 'Cart item not found'
      ];
    }
    
    $this->cart->update($cart_id, $quantity);
    
    return [
      'success' => true,
      'message' => 'Cart updated',
      'cart_id' => $cart_id,
      'quantity' => $quantity,
      'session_id' => $this->session->getId()
    ];
  }
  
  /**
   * Get schema and description for remove_from_cart tool
   * 
   * @return array
   */
  public function getRemoveFromCartSchema(): array {
    return [
      'name' => 'remove_from_cart',
      'description' => 'Remove product from shopping cart',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'cart_id' => [
            'type' => 'integer',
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
  public function getRemoveFromCartData(array $arguments): array {
    // Handle session_id from arguments
    if (!empty($arguments['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $arguments['session_id'])) {
      $this->session->start($arguments['session_id']);
    }
    
    $cart_id = !empty($arguments['cart_id']) ? (int)$arguments['cart_id'] : 0;
    
    if ($cart_id <= 0) {
      return [
        'success' => false,
        'error' => 'Cart ID is required'
      ];
    }
    
    if (!$this->cart->has($cart_id)) {
      return [
        'success' => false,
        'error' => 'Cart item not found'
      ];
    }
    
    $this->cart->remove($cart_id);
    
    return [
      'success' => true,
      'message' => 'Product removed from cart',
      'cart_id' => $cart_id,
      'session_id' => $this->session->getId()
    ];
  }
}

