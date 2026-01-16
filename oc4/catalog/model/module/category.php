<?php
namespace Opencart\Catalog\Model\Extension\Agentfy\Module;

class Category extends \Opencart\System\Engine\Model {
  
  /**
   * Get schema and description for list_categories tool
   * 
   * @return array
   */
  public function getListCategoriesSchema(): array {
    return [
      'name' => 'list_categories',
      'description' => 'Get list of product categories',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'parent_id' => [
            'type' => 'integer',
            'description' => 'Parent category ID (0 for root categories)'
          ]
        ]
      ]
    ];
  }
  
  /**
   * Get categories data
   * 
   * @param array $arguments
   * @return array
   */
  public function getListCategoriesData(array $arguments): array {
    $this->load->model('catalog/category');
    
    $parent_id = !empty($arguments['parent_id']) ? (int)$arguments['parent_id'] : 0;
    
    $categories = $this->model_catalog_category->getCategories($parent_id);
    
    $categories_list = [];
    foreach ($categories as $category) {
      $categories_list[] = [
        'category_id' => (int)$category['category_id'],
        'name' => $category['name'],
        'parent_id' => (int)$category['parent_id'],
        'sort_order' => (int)$category['sort_order'],
        'image' => $category['image'] ?? '',
        'description' => !empty($category['description']) ? oc_substr(trim(strip_tags(html_entity_decode($category['description'], ENT_QUOTES, 'UTF-8'))), 0, 200) . '..' : ''
      ];
    }
    
    return [
      'categories' => $categories_list
    ];
  }
}

