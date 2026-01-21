<?php
class ModelExtensionModuleAgentfyManufacturer extends Model {

  /**
   * Get schema and description for list_manufacturers tool
   *
   * @return array
   */
  public function getListManufacturersSchema() {
    return [
      'name' => 'list_manufacturers',
      'description' => 'Get list of manufacturers',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'sort' => [
            'type' => 'string',
            'description' => 'Sort field',
            'enum' => ['name', 'sort_order']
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
            'description' => 'Number of manufacturers per page'
          ]
        ]
      ]
    ];
  }

  /**
   * Get manufacturers data
   *
   * @param array $arguments
   * @return array
   */
  public function getListManufacturersData($arguments) {
    $this->load->model('catalog/manufacturer');

    $data = array();

    if (!empty($arguments['sort'])) {
      $data['sort'] = $arguments['sort'];
    }

    if (!empty($arguments['order'])) {
      $data['order'] = $arguments['order'];
    }

    $page = !empty($arguments['page']) ? (int)$arguments['page'] : 1;
    $limit = !empty($arguments['limit']) ? (int)$arguments['limit'] : 20;

    if ($page < 1) {
      $page = 1;
    }

    $data['start'] = ($page - 1) * $limit;
    $data['limit'] = $limit;

    $manufacturers = $this->model_catalog_manufacturer->getManufacturers($data);

    $manufacturers_list = array();
    foreach ($manufacturers as $manufacturer) {
      $manufacturers_list[] = array(
        'manufacturer_id' => (int)$manufacturer['manufacturer_id'],
        'name' => $manufacturer['name'],
        'image' => isset($manufacturer['image']) ? $manufacturer['image'] : '',
        'sort_order' => (int)$manufacturer['sort_order']
      );
    }

    return array(
      'page' => $page,
      'limit' => $limit,
      'manufacturers' => $manufacturers_list
    );
  }
}
