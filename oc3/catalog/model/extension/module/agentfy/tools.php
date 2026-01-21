<?php
class ModelExtensionModuleAgentfyTools extends Model {

  /**
   * Get all available customer-facing tools schemas
   *
   * @return array
   */
  public function getAllToolsSchemas() {
    $this->load->model('extension/module/agentfy/chat');
    $this->load->model('extension/module/agentfy/product');
    $this->load->model('extension/module/agentfy/category');
    $this->load->model('extension/module/agentfy/manufacturer');
    $this->load->model('extension/module/agentfy/cart');

    return [
      $this->model_extension_module_agentfy_chat->getChatSchema(),
      $this->model_extension_module_agentfy_product->getSearchProductsSchema(),
      $this->model_extension_module_agentfy_category->getListCategoriesSchema(),
      $this->model_extension_module_agentfy_manufacturer->getListManufacturersSchema(),
      $this->model_extension_module_agentfy_cart->getCartSchema(),
      $this->model_extension_module_agentfy_cart->getAddToCartSchema(),
      $this->model_extension_module_agentfy_cart->getUpdateCartSchema(),
      $this->model_extension_module_agentfy_cart->getRemoveFromCartSchema(),
    ];
  }
}
