<?php
namespace Opencart\Catalog\Model\Extension\Agentfy\Module;

class Tools extends \Opencart\System\Engine\Model {
  
  /**
   * Get all available tools schemas
   * 
   * @return array
   */
  public function getAllToolsSchemas(): array {
    $schemas = [];
    
    // Load all tool models
    $this->load->model('extension/agentfy/module/chat');
    $this->load->model('extension/agentfy/module/product');
    $this->load->model('extension/agentfy/module/category');
    $this->load->model('extension/agentfy/module/manufacturer');
    $this->load->model('extension/agentfy/module/cart');
    
    // Collect all schemas
    $schemas[] = $this->model_extension_agentfy_module_chat->getChatSchema();
    $schemas[] = $this->model_extension_agentfy_module_product->getSearchProductsSchema();
    $schemas[] = $this->model_extension_agentfy_module_category->getListCategoriesSchema();
    $schemas[] = $this->model_extension_agentfy_module_manufacturer->getListManufacturersSchema();
    $schemas[] = $this->model_extension_agentfy_module_cart->getCartSchema();
    $schemas[] = $this->model_extension_agentfy_module_cart->getAddToCartSchema();
    $schemas[] = $this->model_extension_agentfy_module_cart->getUpdateCartSchema();
    $schemas[] = $this->model_extension_agentfy_module_cart->getRemoveFromCartSchema();
    
    return $schemas;
  }
}

