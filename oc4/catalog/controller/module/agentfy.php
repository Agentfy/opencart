<?php
namespace Opencart\Catalog\Controller\Extension\Agentfy\Module;

class Agentfy extends \Opencart\System\Engine\Controller
{
  private $error = [];
  public function __construct($registry) {
    parent::__construct($registry);
    if(!isset($this->user)){
        $this->user = new \Opencart\System\Library\Cart\User($registry);
    }
}
  public function index()
  {
    $this->load->model("extension/agentfy/module/agentfy");

    if ($this->config->get("module_agentfy_status")) {
      $this->load->language("extension/agentfy/module/agentfy");

      $_config = new \Opencart\System\Engine\Config();
      $_config->addPath(DIR_EXTENSION . 'agentfy/system/config/');
      $_config->load("agentfy");

      $config_setting = $_config->get("agentfy_setting");

      $setting = array_replace_recursive(
        (array) $config_setting,
        (array) $this->config->get("module_agentfy_setting")
      );


      $config_display = $_config->get("agentfy_display");

      $settingDisplay = array_replace_recursive(
        (array) $config_display,
        (array) $this->config->get("module_agentfy_display")
      );

      $data["code"] = html_entity_decode(
        $setting["api_key"],
        ENT_QUOTES,
        "UTF-8"
      );
      $data["agentId"] = html_entity_decode(
        $setting["agent_id"],
        ENT_QUOTES,
        "UTF-8"
      );

      $settingDisplay['apiUrl'] = html_entity_decode(
        $setting["api_url"],
        ENT_QUOTES,
        "UTF-8"
      );
    }


    $timestamp = date("Ymd");
      
    $nowDate = new \DateTime();

    if (empty($setting['last_update_client']) || (!empty($setting['last_update_client']) && ($nowDate->getTimestamp() - $setting['last_update_client']) > 86400)) {
      file_put_contents(DIR_EXTENSION.'agentfy/catalog/view/javascript/agentfy-client-latest.umd.js', file_get_contents("https://sdk.agentfy.ai/client-latest.umd.js"));
      $setting['last_update_client'] = $nowDate->getTimestamp();
      $this->model_extension_agentfy_module_agentfy->editSettingValue('module_agentfy', 'module_agentfy_setting', $setting);
    }

    $data['agentfy_client'] = "extension/agentfy/catalog/view/javascript/agentfy-client-latest.umd.js?t=" . $timestamp;


    $data['options']= $settingDisplay;

    if (!empty($data['options']['welcomeMessage'])) {
      $data['options']['welcomeMessage'] = $data['options']['welcomeMessage'][$this->config->get('config_language_id')];
  }

    $data["error"] = $this->error;

    $this->response->addHeader("Content-Type: application/json");
    $this->response->setOutput(json_encode($data));
  }

  public function content_top_before(string &$route, array &$args)
  {
    $this->load->model("extension/agentfy/module/agentfy");
    if ($this->config->get("module_agentfy_status")) {
      $_config = new \Opencart\System\Engine\Config();
      $_config->addPath(DIR_EXTENSION . 'agentfy/system/config/');
      $_config->load("agentfy");

      $config_setting = $_config->get("module_agentfy_setting");

      $setting = array_replace_recursive(
        (array) $config_setting,
        (array) $this->config->get("module_agentfy_setting")
      );
      if ($setting['admin_only_access'] && !$this->user->isLogged()) {
        return;
      }
      
      $this->document->addScript("extension/agentfy/catalog/view/javascript/agentfy.js" );

    }
  }

  public function mcp() {
    $this->response->addHeader('Content-Type: application/json');
    
    // Handle session ID from query parameter, header, or request params
    $session_id = null;
    if (!empty($this->request->get['session_id'])) {
      $session_id = $this->request->get['session_id'];
    } elseif (!empty($this->request->server['HTTP_X_SESSION_ID'])) {
      $session_id = $this->request->server['HTTP_X_SESSION_ID'];
    }
    
    // Restart session with provided session_id if available
    if ($session_id && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $session_id)) {
      $this->session->start($session_id);
    }
    
    $input = file_get_contents('php://input');
    $request = json_decode($input, true);
    
    if (!$request || !isset($request['method'])) {
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $request['id'] ?? null,
        'error' => [
          'code' => -32700,
          'message' => 'Parse error'
        ]
      ]));
      return;
    }
    
    $method = $request['method'];
    $id = $request['id'] ?? null;
    $params = $request['params'] ?? [];
    
    // Handle session_id from params (for any method)
    if (!empty($params['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $params['session_id'])) {
      $this->session->start($params['session_id']);
      $session_id = $params['session_id'];
    }
    
    // Handle session_id from arguments (for tools/call)
    if ($method === 'tools/call' && !empty($params['arguments']['session_id']) && preg_match('/^[a-zA-Z0-9,\-]{22,52}$/', $params['arguments']['session_id'])) {
      $this->session->start($params['arguments']['session_id']);
      $session_id = $params['arguments']['session_id'];
    }
    
    // Handle initialize
    if ($method === 'initialize') {
      // Get current session ID (or generate new one)
      $current_session_id = $this->session->getId();
      
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => [
          'protocolVersion' => '2024-11-05',
          'capabilities' => [
            'tools' => [
              'listChanged' => true
            ]
          ],
          'serverInfo' => [
            'name' => 'agentfy-chat',
            'version' => '1.0.0'
          ],
          'session_id' => $current_session_id
        ]
      ]));
      return;
    }
    
    // Handle tools/list
    if ($method === 'tools/list') {
      $this->load->model('extension/agentfy/module/tools');
      $tools = $this->model_extension_agentfy_module_tools->getAllToolsSchemas();
      
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => [
          'tools' => $tools
        ]
      ]));
      return;
    }
    
    // Handle tools/call
    if ($method === 'tools/call') {
      $toolName = $params['name'] ?? '';
      $arguments = $params['arguments'] ?? [];
      
      $result = null;
      
      if ($toolName === 'chat') {
        $this->load->model('extension/agentfy/module/chat');
        $data = $this->model_extension_agentfy_module_chat->getChatData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => $data['text']
            ]
          ]
        ];
      } elseif ($toolName === 'search_products') {
        $this->load->model('extension/agentfy/module/product');
        $data = $this->model_extension_agentfy_module_product->getSearchProductsData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => false
        ];
      } elseif ($toolName === 'list_categories') {
        $this->load->model('extension/agentfy/module/category');
        $data = $this->model_extension_agentfy_module_category->getListCategoriesData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => false
        ];
      } elseif ($toolName === 'list_manufacturers') {
        $this->load->model('extension/agentfy/module/manufacturer');
        $data = $this->model_extension_agentfy_module_manufacturer->getListManufacturersData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => false
        ];
      } elseif ($toolName === 'get_cart') {
        $this->load->model('extension/agentfy/module/cart');
        $data = $this->model_extension_agentfy_module_cart->getCartData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => false
        ];
      } elseif ($toolName === 'add_to_cart') {
        $this->load->model('extension/agentfy/module/cart');
        $data = $this->model_extension_agentfy_module_cart->getAddToCartData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => !$data['success']
        ];
      } elseif ($toolName === 'update_cart') {
        $this->load->model('extension/agentfy/module/cart');
        $data = $this->model_extension_agentfy_module_cart->getUpdateCartData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => !$data['success']
        ];
      } elseif ($toolName === 'remove_from_cart') {
        $this->load->model('extension/agentfy/module/cart');
        $data = $this->model_extension_agentfy_module_cart->getRemoveFromCartData($arguments);
        $result = [
          'content' => [
            [
              'type' => 'text',
              'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ]
          ],
          'isError' => !$data['success']
        ];
      } else {
        $this->response->setOutput(json_encode([
          'jsonrpc' => '2.0',
          'id' => $id,
          'error' => [
            'code' => -32601,
            'message' => 'Method not found'
          ]
        ]));
        return;
      }
      
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result
      ]));
      return;
    }
    
    // Unknown method
    $this->response->setOutput(json_encode([
      'jsonrpc' => '2.0',
      'id' => $id,
      'error' => [
        'code' => -32601,
        'message' => 'Method not found'
      ]
    ]));
  }

  /**
   * MCP Admin endpoint - provides admin tools via API key authentication
   * This endpoint allows external services (like agentfy.ai) to manage products, categories, manufacturers
   */
  public function mcpAdmin() {
    $this->response->addHeader('Content-Type: application/json');
    $this->response->addHeader('Access-Control-Allow-Origin: *');
    $this->response->addHeader('Access-Control-Allow-Methods: POST, OPTIONS');
    $this->response->addHeader('Access-Control-Allow-Headers: Content-Type, X-Api-Key, Authorization');

    // Handle preflight OPTIONS request
    if ($this->request->server['REQUEST_METHOD'] === 'OPTIONS') {
      $this->response->setOutput('');
      return;
    }

    // Get API key from header or query parameter
    $api_key = null;
    if (!empty($this->request->server['HTTP_X_API_KEY'])) {
      $api_key = $this->request->server['HTTP_X_API_KEY'];
    } elseif (!empty($this->request->server['HTTP_AUTHORIZATION'])) {
      // Support Bearer token format
      $auth = $this->request->server['HTTP_AUTHORIZATION'];
      if (preg_match('/^Bearer\s+(.+)$/i', $auth, $matches)) {
        $api_key = $matches[1];
      }
    } elseif (!empty($this->request->get['api_key'])) {
      $api_key = $this->request->get['api_key'];
    }

    // Validate API key
    $_config = new \Opencart\System\Engine\Config();
    $_config->addPath(DIR_EXTENSION . 'agentfy/system/config/');
    $_config->load("agentfy");

    $config_setting = $_config->get("agentfy_setting");
    $setting = array_replace_recursive(
      (array) $config_setting,
      (array) $this->config->get("module_agentfy_setting")
    );

    $valid_api_key = $setting['mcp_api_key'] ?? '';

    if (empty($valid_api_key) || empty($api_key) || !hash_equals($valid_api_key, $api_key)) {
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => null,
        'error' => [
          'code' => -32603,
          'message' => 'Invalid or missing API key'
        ]
      ]));
      return;
    }

    $input = file_get_contents('php://input');
    $request = json_decode($input, true);

    if (!$request || !isset($request['method'])) {
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $request['id'] ?? null,
        'error' => [
          'code' => -32700,
          'message' => 'Parse error'
        ]
      ]));
      return;
    }

    $method = $request['method'];
    $id = $request['id'] ?? null;
    $params = $request['params'] ?? [];

    // Handle initialize
    if ($method === 'initialize') {
      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => [
          'protocolVersion' => '2024-11-05',
          'capabilities' => [
            'tools' => [
              'listChanged' => true
            ]
          ],
          'serverInfo' => [
            'name' => 'agentfy-admin-mcp',
            'version' => '1.0.0'
          ]
        ]
      ]));
      return;
    }

    // Handle tools/list
    if ($method === 'tools/list') {
      $this->load->model('extension/agentfy/module/admin');
      $tools = $this->model_extension_agentfy_module_admin->getAllToolsSchemas();

      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => [
          'tools' => $tools
        ]
      ]));
      return;
    }

    // Handle tools/call
    if ($method === 'tools/call') {
      $toolName = $params['name'] ?? '';
      $arguments = $params['arguments'] ?? [];

      $this->load->model('extension/agentfy/module/admin');

      $result = null;
      $data = null;
      $isError = false;

      // Products tools
      if ($toolName === 'admin_list_products') {
        $data = $this->model_extension_agentfy_module_admin->listProducts($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_get_product') {
        $data = $this->model_extension_agentfy_module_admin->getProduct($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_create_product') {
        $data = $this->model_extension_agentfy_module_admin->createProduct($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_update_product') {
        $data = $this->model_extension_agentfy_module_admin->updateProduct($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_delete_product') {
        $data = $this->model_extension_agentfy_module_admin->deleteProduct($arguments);
        $isError = !$data['success'];
      }
      // Categories tools
      elseif ($toolName === 'admin_list_categories') {
        $data = $this->model_extension_agentfy_module_admin->listCategories($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_get_category') {
        $data = $this->model_extension_agentfy_module_admin->getCategory($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_create_category') {
        $data = $this->model_extension_agentfy_module_admin->createCategory($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_update_category') {
        $data = $this->model_extension_agentfy_module_admin->updateCategory($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_delete_category') {
        $data = $this->model_extension_agentfy_module_admin->deleteCategory($arguments);
        $isError = !$data['success'];
      }
      // Manufacturers tools
      elseif ($toolName === 'admin_list_manufacturers') {
        $data = $this->model_extension_agentfy_module_admin->listManufacturers($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_get_manufacturer') {
        $data = $this->model_extension_agentfy_module_admin->getManufacturer($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_create_manufacturer') {
        $data = $this->model_extension_agentfy_module_admin->createManufacturer($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_update_manufacturer') {
        $data = $this->model_extension_agentfy_module_admin->updateManufacturer($arguments);
        $isError = !$data['success'];
      } elseif ($toolName === 'admin_delete_manufacturer') {
        $data = $this->model_extension_agentfy_module_admin->deleteManufacturer($arguments);
        $isError = !$data['success'];
      } else {
        $this->response->setOutput(json_encode([
          'jsonrpc' => '2.0',
          'id' => $id,
          'error' => [
            'code' => -32601,
            'message' => 'Tool not found: ' . $toolName
          ]
        ]));
        return;
      }

      $result = [
        'content' => [
          [
            'type' => 'text',
            'text' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
          ]
        ],
        'isError' => $isError
      ];

      $this->response->setOutput(json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result
      ]));
      return;
    }

    // Unknown method
    $this->response->setOutput(json_encode([
      'jsonrpc' => '2.0',
      'id' => $id,
      'error' => [
        'code' => -32601,
        'message' => 'Method not found'
      ]
    ]));
  }
}
