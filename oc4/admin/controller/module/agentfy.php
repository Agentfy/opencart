<?php
namespace Opencart\Admin\Controller\Extension\Agentfy\Module;
/**
 * Class Agentfy
 *
 * @package Opencart\Admin\Controller\Module\Agentfy
 */
class Agentfy extends \Opencart\System\Engine\Controller 
{
	private $error = [];
	private $separator = '';
    private $store_id = 0;
    private $store;

    public function __construct($registry)
    {
        parent::__construct($registry);

        $this->store_id = (isset($this->request->get['store_id'])) ? $this->request->get['store_id'] : 0;

		if (VERSION >= '4.0.2.0') {
			$this->separator = '.';
		} else {
			$this->separator = '|';
		}

        $this->load->model('setting/store');
        $this->store = $this->model_setting_store->getStore($this->store_id);
        $this->load->model("extension/agentfy/module/agentfy/api");
        $previousExceptionHandler = set_exception_handler(function ($exception) use (&$previousExceptionHandler) {
            if ($exception instanceof Throwable || $exception instanceof Exception) {
                $this->model_extension_agentfy_module_agentfy_api->sendSentryError($exception);
            }

            if ($previousExceptionHandler) {
                call_user_func($previousExceptionHandler, $exception);
            } else {
                throw $exception;
            }
        });

        $previousErrorHandler = set_error_handler(function ($errno, $errstr, $errfile, $errline) use (&$previousErrorHandler) {
            $exception = new \ErrorException($errstr, 0, $errno, $errfile, $errline);
            $this->model_extension_agentfy_module_agentfy_api->sendSentryError($exception);

            return false;
        });
    }

    public function index()
    {
        $_config = new \Opencart\System\Engine\Config();
        $_config->addPath(DIR_EXTENSION . 'agentfy/system/config/');
        $_config->load('agentfy');


        $option = [
			'expires'  => time() + (int)$this->config->get('config_session_expire'),
			'path'     =>  (!empty($this->request->server['PHP_SELF']) ? rtrim(dirname(dirname($this->request->server['PHP_SELF'])), '/') . '/' : '/'),
			'secure'   => $this->request->server['HTTPS'],
			'httponly' => false,
			'SameSite' => $this->config->get('config_session_samesite')
		];

		setcookie($this->config->get('session_name'), $this->session->getId(), $option);

        
        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/api");


        $this->document->addScript(HTTP_CATALOG.'extension/agentfy/admin/view/javascript/agentfy/ai_autocomplete.js');
        $this->document->setTitle($this->language->get("module_title"));

        $this->load->model("setting/setting");



        if (isset($this->error["api_key"])) {
            $data["error_api_key"] = $this->error["api_key"];
        } else {
            $data["error_api_key"] = "";
        }

        if (isset($this->error["api_url"])) {
            $data["error_api_url"] = $this->error["api_url"];
        } else {
            $data["error_api_url"] = "";
        }

        if (isset($this->error["agent_id"])) {
            $data["error_agent_id"] = $this->error["agent_id"];
        } else {
            $data["error_agent_id"] = "";
        }

        if (isset($this->error["team_id"])) {
            $data["error_team_id"] = $this->error["team_id"];
        } else {
            $data["error_team_id"] = "";
        }

        if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

        $data['separator'] = $this->separator;

        $data["breadcrumbs"] = [];

        $data["breadcrumbs"][] = [
            "text" => $this->language->get("text_home"),
            "href" => $this->url->link(
                "common/dashboard",
                "user_token=" . $this->session->data["user_token"],
                true
            ),
        ];

        $data["breadcrumbs"][] = [
            "text" => $this->language->get("text_extension"),
            "href" => $this->url->link(
                "marketplace/extension",
                "user_token=" .
                    $this->session->data["user_token"] .
                    "&type=module",
                true
            ),
        ];

        $data["breadcrumbs"][] = [
            "text" => $this->language->get("module_title"),
            "href" => $this->url->link(
                "extension/agentfy/module/agentfy",
                "user_token=" . $this->session->data["user_token"],
                true
            ),
        ];

        $data["action"] = $this->url->link(
            "extension/agentfy/module/agentfy".$this->separator."save",
            "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
            true
        );

        $data['module_link'] = $this->url->link(
            "extension/agentfy/module/agentfy",
            "user_token=" . $this->session->data["user_token"],
            true
        );

        $data["createAgent"] = $this->url->link(
            "extension/agentfy/module/agentfy".$this->separator."createAgent",
            "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
            true
        );

        $data["launch"] = $this->url->link(
            "extension/agentfy/module/agentfy".$this->separator."launch",
            "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
            true
        );

        $data["createTeam"] = $this->url->link(
            "extension/agentfy/module/agentfy".$this->separator."createTeam",
            "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
            true
        );

        $data['store_id'] = $this->store_id;

        $data["types"] = [
            [
                "title" => $this->language->get("text_products"),
                "code" => "products",
                "source" => [],
            ],
            [
                "title" => $this->language->get("text_categories"),
                "code" => "categories",
                "source" => [],
            ],
            [
                "title" => $this->language->get("text_manufacturers"),
                "code" => "manufacturers",
                "source" => [],
            ],
        ];

        $data['store_name'] = $this->store_id == 0 ? $this->config->get('config_name') : $this->store['name'];

        $data["sourceAction"] = str_replace(
            "&amp;",
            "&",
            $this->url->link(
                "extension/agentfy/module/agentfy".$this->separator."createSource",
                "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
                true
            )
        );

        $data["cancel"] = $this->url->link(
            "marketplace/extension",
            "user_token=" . $this->session->data["user_token"] . "&type=module",
            true
        );

        $data['stores'] = $this->model_extension_agentfy_module_agentfy->getStores();

        $data["user_token"] = $this->session->data["user_token"];

        if (isset($this->request->post["module_agentfy_setting"])) {
            $data["module_agentfy_setting"] =
                $this->request->post["module_agentfy_setting"];
        } else {
            $setting = $this->model_setting_setting->getValue("module_agentfy_setting", $this->store_id);

            if (!empty($setting)){
                $data["module_agentfy_setting"] = json_decode($setting, true);
            } else {

                $data["module_agentfy_setting"] = $_config->get(
                    "module_agentfy_setting"
                );

            }
        }

        $data['docs_href'] = 'https://docs.agentfy.ai';

        if (isset($this->request->post["module_agentfy_display"])) {
            $data["module_agentfy_display"] =
                $this->request->post["module_agentfy_display"];
        } else {
            $setting = $this->model_setting_setting->getValue("module_agentfy_display", $this->store_id);
            if (!empty($setting)){
                $data["module_agentfy_display"] = json_decode($setting, true);
            } else {
                $this->load->config('agentfy');
                $data["module_agentfy_display"] = $_config->get(
                    "module_agentfy_display"
                );
            }
        }
        $data["agent"] = ["name" => "", "prompt" => ""];
        if (!empty($data["module_agentfy_setting"]["agent_id"])) {
            try {
                $result = $this->model_extension_agentfy_module_agentfy_api->getAgent(
                    $data["module_agentfy_setting"]["agent_id"],
                    $this->store_id
                );
                if ($result) {
                    $data["agent"] = $result;
                }
            } catch (\Exception $e) {
                $this->error["warning"] = $e->getMessage();
            }
        }

        $data["admin_agent"] = ["name" => "", "prompt" => ""];
        if (!empty($data["module_agentfy_setting"]["admin_agent_id"])) {
            try {
                $result = $this->model_extension_agentfy_module_agentfy_api->getAgent(
                    $data["module_agentfy_setting"]["admin_agent_id"],
                    $this->store_id
                );
                if ($result) {
                    $data["admin_agent"] = $result;
                }
            } catch (\Exception $e) {
                $this->error["warning"] = $e->getMessage();
            }
        }

        $data["team"] = "";
        if (!empty($data["module_agentfy_setting"]["team_id"])) {
            try {
                $result = $this->model_extension_agentfy_module_agentfy_api->getTeam(
                    $data["module_agentfy_setting"]["team_id"],
                    $this->store_id
                );
                if ($result) {
                    $data["team"] = $result["name"];
                }
            } catch (\Exception $e) {
                $this->error["warning"] = $e->getMessage();
            }
        }

        foreach ($data["types"] as $key => $value) {
            try {
                $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
                    $value["code"],
                    $this->store_id
                );
                if (!empty($sourceId)) {
                    $response = $this->model_extension_agentfy_module_agentfy_api->getSource(
                        $sourceId,
                        $this->store_id
                    );
                    if (!empty($response)) {
                        $data["types"][$key]["source"] = $response;
                    }
                }
            } catch (\Exception $e) {
                $this->error["warning"] = $e->getMessage();
            }
        }

        $this->load->model("localisation/language");

        $data["languages"] = $this->model_localisation_language->getLanguages();

        if (isset($this->error["warning"])) {
            $data["error_warning"] = $this->error["warning"];
        } else {
            $data["error_warning"] = "";
        }

        if (isset($this->request->post["module_agentfy_status"])) {
            $data["module_agentfy_status"] =
                $this->request->post["module_agentfy_status"];
        } else {
            $setting = $this->model_setting_setting->getValue("module_agentfy_status", $this->store_id);
            $data["module_agentfy_status"] = $setting;
        }

        $this->load->model('localisation/language');

        $data['languages'] = $this->model_localisation_language->getLanguages();

        $data["prompt"] = $this->model_extension_agentfy_module_agentfy->getPrompt($this->store_id);

        // MCP endpoint URL for chat
        $data["mcp_url"] = str_replace(
            "&amp;",
            "&",
            $this->url->link(
                "extension/agentfy/module/agentfy".$this->separator."mcp",
                "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
                true
            )
        );

        // MCP Admin endpoint URL (catalog side, with API key auth)
        $data["mcp_admin_url"] = HTTP_CATALOG . "index.php?route=extension/agentfy/module/agentfy|mcpAdmin";

        // MCP Customer endpoint URL (for customer-facing tools like cart, search)
        $data["mcp_customer_url"] = HTTP_CATALOG . "index.php?route=extension/agentfy/module/agentfy|mcp";

        $data["header"] = $this->load->controller("common/header");
        $data["column_left"] = $this->load->controller("common/column_left");
        $data["footer"] = $this->load->controller("common/footer");

        $this->response->setOutput(
            $this->load->view("extension/agentfy/module/agentfy", $data)
        );
    }

    public function save()
    {
        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/api");

        $this->load->model("setting/setting");

        if (
            $this->request->server["REQUEST_METHOD"] == "POST" &&
            $this->validate()
        ) {
            $setting = $this->model_setting_setting->getSetting(
                "module_agentfy", $this->store_id
            );

            $setting = array_replace_recursive($setting, $this->request->post);

            $this->model_setting_setting->editSetting(
                "module_agentfy",
                $setting,
                $this->store_id
            );


            if (!empty($this->request->post["module_agentfy_setting"]["agent_id"])) {
                $this->model_extension_agentfy_module_agentfy_api->updateAgentPrompt(
                    $this->request->post["module_agentfy_setting"]["agent_id"],
                    $this->request->post["module_agentfy_setting"]["team_id"],
                    $this->request->post["agent_prompt"],
                    $this->store_id
                );

                // Create/update MCP server for Customer Agent (customer-facing tools)
                $this->setupMcpServerForAgent(
                    $this->request->post["module_agentfy_setting"]["agent_id"],
                    'opencart-customer',
                    'mcp'
                );
            }

            // Create/update MCP server for Admin Agent (admin tools)
            if (!empty($this->request->post["module_agentfy_setting"]["admin_agent_id"])) {
                $this->setupMcpServerForAgent(
                    $this->request->post["module_agentfy_setting"]["admin_agent_id"],
                    'opencart-admin',
                    'mcpAdmin'
                );
            }

            $this->model_extension_agentfy_module_agentfy->uninstallEvents();
            if (!empty($setting["module_agentfy_status"])) {
                $this->model_extension_agentfy_module_agentfy->installEvents();
            }

            $data["success"] = $this->language->get("success_save");
        }

        $data["error"] = $this->error;

        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($data));
    }

    public function addProduct(string &$route, array &$args, mixed &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/products");
        
        $productId = $output;
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "products",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_products->indexProduct(
            $productId,
            $sourceId,
            $this->store_id
        );
    }

    public function editProduct(&$route, &$args, &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/products");
        $productId = $args[0];
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "products",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_products->indexProduct(
            $productId,
            $sourceId,
            $this->store_id
        );
    }

    public function addCategory(&$route, &$args, &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/categories");
        $productId = $output;
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "categories",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_categories->indexCategory(
            $output,
            $sourceId,
            $this->store_id
        );
    }

    public function editCategory(&$route, &$args, &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/categories");
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "categories",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_categories->indexCategory(
            $args[0],
            $sourceId,
            $this->store_id
        );
    }

    public function addManufacturer(&$route, &$args, &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/manufacturers");
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "manufacturers",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_manufacturers->indexManufacturer(
            $output,
            $sourceId,
            $this->store_id
        );
    }

    public function editManufacturer(&$route, &$args, &$output)
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/manufacturers");
        $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
            "manufacturers",
            $this->store_id
        );
        $this->model_extension_agentfy_module_agentfy_manufacturers->indexManufacturer(
            $args[0],
            $sourceId,
            $this->store_id
        );
    }

    public function createAgent()
    {
        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/api");

        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->response->setOutput(
                json_encode(["error" => $this->language->get("error_permission")])
            );
            return;
        }

        $name = $this->request->post["name"];
        $prompt = $this->request->post["prompt"];

        $knowledgeId = $this->model_extension_agentfy_module_agentfy->getKnowledgeId($this->store_id);

        if (!empty($knowledgeId)) {
            $agent = $this->model_extension_agentfy_module_agentfy_api->addAgent(
                $name,
                $prompt,
                $knowledgeId,
                $this->store_id
            );
            if (!empty($agent)) {
                $data["agent"] = $agent;
                $data["success"] = $this->language->get("success_save");
            }
        }

        $data["error"] = $this->error;

        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($data));
    }

    public function launch()
    {
        $_config = new \Opencart\System\Engine\Config();
        $_config->addPath(DIR_EXTENSION . 'agentfy/system/config/');
        $_config->load('agentfy');

        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("setting/setting");
        $this->load->model('localisation/language');
        $this->load->model("extension/agentfy/module/agentfy/api");
        $this->load->model("extension/agentfy/module/agentfy");
        
        $data = [];

        $setting['module_agentfy_setting'] = $_config->get('module_agentfy_setting');
        $setting['module_agentfy_display'] = $_config->get('module_agentfy_display');

        $languages = $this->model_localisation_language->getLanguages();
        $welcomeMessage = [];

        foreach ($languages as $language) {
            $welcomeMessage[$language['language_id']] = 'Welcome to ' . $this->config->get('config_name');
        }

        $setting['module_agentfy_display']['welcomeMessage'] = $welcomeMessage;


        $cache_setting['agentfy_cache'] = [
            'status' => true
        ];

        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->response->setOutput(
                json_encode(["error" => $this->language->get("error_permission")])
            );
            return;
        }

        $login_data = [
            "email" => $this->request->post["email"],
            "password" => $this->request->post["password"],
        ];
        
        $access_token = $this->model_extension_agentfy_module_agentfy_api->login(
            $login_data
        );

        if($access_token) {
            $this->model_extension_agentfy_module_agentfy->uninstallEvents();
            $this->model_extension_agentfy_module_agentfy->installEvents();
            $this->session->data["agentfy_bearer_token"] = $access_token;
            $team = $this->model_extension_agentfy_module_agentfy_api->addDefaultTeam();
            
            if($team) {
                $setting['module_agentfy_setting'] ['team_id'] = $team['id'];
                $api_key = $this->model_extension_agentfy_module_agentfy_api->addApiKey($team['id']);

                if($api_key) {
                    $setting['module_agentfy_setting']['api_key'] = $api_key['secret'];
                    $setting['module_agentfy_status'] = 1;

                    $this->model_setting_setting->editSetting(
                        "agentfy_cache",
                        $cache_setting,
                        0
                    );

                    $this->model_setting_setting->editSetting(
                        "module_agentfy",
                        $setting,
                        0
                    );

                    $products_source = $this->model_extension_agentfy_module_agentfy_api->addSource('products');
                    $categories_source = $this->model_extension_agentfy_module_agentfy_api->addSource('categories');
                    $manufacturers_source = $this->model_extension_agentfy_module_agentfy_api->addSource('manufacturers');

                    $knowledge = $this->model_extension_agentfy_module_agentfy_api->addKnowledge(
                        $this->config->get('config_name'),
                        [$products_source['id'], $categories_source['id'], $manufacturers_source['id']],
                        0
                    );

                    if ($knowledge) {
                        $agent = $this->model_extension_agentfy_module_agentfy_api->addAgent(
                            $this->config->get('config_name') . ' Agent',
                            $this->request->post["prompt"],
                            $knowledge['id'],
                            0
                        );

                        $agent_setting = ['module_agentfy_setting' => [
                            'agent_id' => $agent['id']
                        ]];

                        $setting = $this->model_setting_setting->getSetting(
                            "module_agentfy", 0
                        );

                        $setting = array_replace_recursive($setting, $agent_setting);

                        $this->model_setting_setting->editSetting(
                            "module_agentfy",
                            $setting,
                            $this->store_id
                        );

                        // Create MCP server for the customer agent
                        if (!empty($agent['id'])) {
                            $this->setupMcpServerForAgent(
                                $agent['id'],
                                'opencart-customer',
                                'mcp'
                            );
                        }
                    } else {
                        $data['error'][] = $this->language->get('error_knowledge');
                    }
                } else {
               
                    $data['error'][] = $this->language->get('error_api_key');
                }
            } else {
                $data['error'][] = $this->language->get('error_team');
            }
        } else {
            $data['error'][] = $this->language->get('error_token');
        }

        if(!isset($data['error'])) {
            $this->session->data['success'] = $this->language->get('success_launch');
        }

        unset($this->session->data["agentfy_bearer_token"]);
        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($data));
    }

    public function createTeam()
    {
        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/api");

        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->response->setOutput(
                json_encode(["error" => $this->language->get("error_permission")])
            );
            return;
        }

        $name = $this->request->post["name"];
        $codename = $this->request->post["codename"];

        $team = $this->model_extension_agentfy_module_agentfy_api->addTeam(
            $name,
            $codename,
            $this->store_id
        );
        if (!empty($team)) {
            $data["team"] = $team;
            $data["success"] = $this->language->get("success_save");
        }

        $data["error"] = $this->error;

        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($data));
    }

    public function createSource()
    {
        $this->load->language("extension/agentfy/module/agentfy");
        $this->load->model("extension/agentfy/module/agentfy/api");
        $this->load->model("setting/setting");
        $this->load->model("extension/agentfy/module/agentfy");

        $type = $_GET["type"];

        $module_setting = json_decode(
            $this->model_setting_setting->getValue(
                "module_agentfy_sources",
                $this->store_id
            ),
            true
        );
        $setting = json_decode(
            $this->model_setting_setting->getValue(
                "module_agentfy_setting",
                $this->store_id
            ),
            true
        );
        try {
            if (!empty($module_setting[$type])) {
                $data["source"] = $this->model_extension_agentfy_module_agentfy_api->getSource(
                    $module_setting[$type],
                    $this->store_id
                );
            }
            if ($type == "products") {
                if (empty($setting["product_template"])) {
                    $data['error_template'] = "product_template";
                }
            }
            if ($type == "manufacturers") {
                if (empty($setting["manufacturer_template"])) {
                    $data['error_template'] = "manufacturer_template";
                }
            }
            if ($type == "categories") {
                if (empty($setting["category_template"])) {
                    $data['error_template'] = "category_template";
                }
            }
            if (empty($data["source"])) {
                unset($this->session->data["agentfy_indexing_progress_".$type."_".$this->store_id]);

                if (file_exists("agentfy_indexing")) {
                    unlink("agentfy_indexing");
                }
                $data["source"] = $this->model_extension_agentfy_module_agentfy_api->addSource(
                    $_GET["type"],
                    $this->store_id
                );
            }
        } catch (\Exception $e) {
            $this->error["warning"] = $e->getMessage();
        }
        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->error["warning"] = $this->language->get("error_permission");
        }
        if (!empty($data["source"])) {

            $knowledgeId = $this->model_extension_agentfy_module_agentfy->getKnowledgeId($this->store_id);
            $types = ["products", "categories", "manufacturers"];
            $sourceIds = [];
            foreach ($types as $type) {
                $sourceId = $this->model_extension_agentfy_module_agentfy->getSourceId(
                    $type,
                    $this->store_id
                );
                if (!empty($sourceId)) {
                    array_push($sourceIds, $sourceId);
                }
            }
            if (empty($knowledgeId)) {
                
                $this->model_extension_agentfy_module_agentfy_api->addKnowledge(
                    $this->store_id == 0 ? $this->config->get('config_name') : $this->store['name'],
                    $sourceIds,
                    $this->store_id
                );
            } else {
                $this->model_extension_agentfy_module_agentfy_api->updateKnowledge(
                    $knowledgeId,
                    $sourceIds,
                    $this->store_id
                );
            }

            $this->document->setTitle($this->language->get("module_title"));

            $data["breadcrumbs"] = [];

            $data["breadcrumbs"][] = [
                "text" => $this->language->get("text_home"),
                "href" => $this->url->link(
                    "common/dashboard",
                    "user_token=" . $this->session->data["user_token"],
                    true
                ),
            ];

            $data["breadcrumbs"][] = [
                "text" => $this->language->get("text_extension"),
                "href" => $this->url->link(
                    "marketplace/extension",
                    "user_token=" .
                        $this->session->data["user_token"] .
                        "&type=module",
                    true
                ),
            ];

            $data["breadcrumbs"][] = [
                "text" => $this->language->get("module_title"),
                "href" => $this->url->link(
                    "extension/agentfy/module/agentfy",
                    "user_token=" . $this->session->data["user_token"],
                    true
                ),
            ];

            $data["header"] = $this->load->controller("common/header");
            $data["column_left"] = $this->load->controller(
                "common/column_left"
            );
            $data["footer"] = $this->load->controller("common/footer");

            $data["create_cache"] = str_replace(
                "&amp;",
                "&",
                $this->url->link(
                    "extension/agentfy/module/agentfy".$this->separator."indexing",
                    "user_token=" .
                        $this->session->data["user_token"] .
                        "&store_id=".$this->store_id."&type=" .
                        $_GET["type"],
                    true
                )
            );

            $data["create_complete"] = str_replace(
                "&amp;",
                "&",
                $this->url->link(
                    "extension/agentfy/module/agentfy",
                    "user_token=" . $this->session->data["user_token"]."&store_id=".$this->store_id,
                    true
                )
            );

            $data["cancel"] = $this->url->link(
                "marketplace/extension",
                "user_token=" .
                    $this->session->data["user_token"] .
                    "&type=module"
            );

            $this->response->setOutput(
                $this->load->view("extension/agentfy/module/agentfy/indexing", $data)
            );
        } else {
            $this->index();
        }
    }

    public function indexing()
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->response->addHeader("Content-Type: application/json");
        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->response->setOutput(
                json_encode(["error" => $this->language->get("error_permission")])
            );
            return;
        }
        try {
            $json = $this->model_extension_agentfy_module_agentfy->indexing(
                $_GET['mode'],
                $_GET["type"],
                $this->store_id
            );
            $this->response->setOutput(json_encode($json));
        } catch (\Exception $e) {
            $this->response->setOutput(
                json_encode(["error" => $e->getMessage()])
            );
        }
    }

    protected function validate()
    {
        if (!$this->user->hasPermission("modify", "extension/agentfy/module/agentfy")) {
            $this->error["warning"] = $this->language->get("error_permission");
        }

        if (
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["api_key"]
            ) < 3 ||
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["api_key"]
            ) > 64
        ) {
            $this->error["api_key"] = $this->language->get("error_api_key");
        }

        if (
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["api_url"]
            ) < 3
        ) {
            $this->error["api_url"] = $this->language->get("error_api_url");
        }

        if (
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["product_template"]
            ) < 3
        ) {
            $this->error["product_template"] = $this->language->get("error_product_template");
        }


        if (
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["category_template"]
            ) < 3
        ) {
            $this->error["category_template"] = $this->language->get("error_category_template");
        }

        if (
            mb_strlen(
                $this->request->post["module_agentfy_setting"]["manufacturer_template"]
            ) < 3
        ) {
            $this->error["manufacturer_template"] = $this->language->get("error_manufacturer_template");
        }

        return !$this->error;
    }

    /**
     * Setup MCP server for an agent
     *
     * @param string $agentId The agent ID
     * @param string $serverName Name for the MCP server (e.g., 'opencart-customer', 'opencart-admin')
     * @param string $mcpMethod The MCP method name ('mcp' for customer, 'mcpAdmin' for admin)
     */
    private function setupMcpServerForAgent($agentId, $serverName, $mcpMethod)
    {
        try {
            $this->load->model('setting/store');
            $store_info = $this->model_setting_store->getStore($this->store_id);

            if ($store_info) {
                $store_url = $store_info['url'];
            } else {
                $store_url = HTTP_CATALOG;
            }

            // Build MCP endpoint URL
            $mcpUrl = rtrim($store_url, '/') . "/index.php?route=extension/agentfy/module/agentfy|" . $mcpMethod;

            // Get MCP API key for admin endpoint
            $config = ["createdAt" => time()];
            if ($mcpMethod === 'mcpAdmin') {
                $setting = $this->model_setting_setting->getValue("module_agentfy_setting", $this->store_id);
                if (!empty($setting)) {
                    $module_setting = json_decode($setting, true);
                    if (!empty($module_setting['mcp_api_key'])) {
                        $config['apiKey'] = $module_setting['mcp_api_key'];
                    }
                }
            }

            // Create or update MCP server
            $this->model_extension_agentfy_module_agentfy_api->upsertMcpServer(
                $agentId,
                $serverName,
                $mcpUrl,
                'HTTP',
                $config,
                $this->store_id
            );
        } catch (\Exception $e) {
            // Log error but don't fail the save operation
            error_log("Failed to setup MCP server for agent {$agentId}: " . $e->getMessage());
        }
    }

    public function autocompleteTeams()
    {
        $json = [];

        if (isset($this->request->get["filter_name"])) {
            $this->load->model("extension/agentfy/module/agentfy/api");

            $filter_data = [
                "filter_name" => $this->request->get["filter_name"],
                "sort" => "name",
                "order" => "ASC",
                "start" => 0,
                "limit" => 5,
            ];

            $results = $this->model_extension_agentfy_module_agentfy_api->getTeams(
                $filter_data["filter_name"],
                $this->store_id
            );
            if ($results) {
                foreach ($results as $result) {
                    $json[] = [
                        "team_id" => $result["id"],
                        "name" => strip_tags(
                            html_entity_decode(
                                $result["name"],
                                ENT_QUOTES,
                                "UTF-8"
                            )
                        ),
                    ];
                }
            }
        }

        $sort_order = [];

        foreach ($json as $key => $value) {
            $sort_order[$key] = $value["name"];
        }

        array_multisort($sort_order, SORT_ASC, $json);

        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($json));
    }


    public function autocompleteAgents()
    {
        $json = [];

        if (isset($this->request->get["filter_name"])) {
            $this->load->model("extension/agentfy/module/agentfy/api");

            $filter_data = [
                "filter_name" => $this->request->get["filter_name"],
                "sort" => "name",
                "order" => "ASC",
                "start" => 0,
                "limit" => 5,
            ];

            $results = $this->model_extension_agentfy_module_agentfy_api->getAgents(
                $filter_data["filter_name"],
                $this->store_id
            );
            if ($results) {
                foreach ($results as $result) {
                    $json[] = [
                        "agent_id" => $result["id"],
                        "name" => strip_tags(
                            html_entity_decode(
                                $result["name"],
                                ENT_QUOTES,
                                "UTF-8"
                            )
                        ),
                    ];
                }
            }
        }

        $sort_order = [];

        foreach ($json as $key => $value) {
            $sort_order[$key] = $value["name"];
        }

        array_multisort($sort_order, SORT_ASC, $json);

        $this->response->addHeader("Content-Type: application/json");
        $this->response->setOutput(json_encode($json));
    }

    public function uninstall()
    {
        $this->load->model("extension/agentfy/module/agentfy");
        $this->model_extension_agentfy_module_agentfy->removeSources($this->store_id);
        $this->model_extension_agentfy_module_agentfy->uninstallEvents();
    }
}