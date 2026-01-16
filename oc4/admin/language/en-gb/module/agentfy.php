<?php
// Heading
$_['heading_title']     = '<div style="display: flex; justify-content: space-between; align-items: center;"><span>Agentfy.AI</span><img src="' . HTTP_CATALOG . 'extension/agentfy/image/badge.svg"/></div>';
$_['module_title']      = 'Agentfy.AI';

// Text
$_['text_extension']    = 'Extensions';
$_['text_success']      = 'Success: You have modified Agentfy.AI!';
$_['text_edit']         = 'Edit Agentfy.AI';
$_['text_indexing']     = 'Indexing';
$_['text_sources']      = 'Sources';
$_['text_count_documents'] = 'Count Documents';
$_['text_launch']       = 'You can set up agentfy instantly by filling in just the login and password from your personal account in agentfy.ai and the prompt for the agent who will use the chat bot';

$_['button_reindex']    = 'Reindex';

// Entry
$_['entry_email']       = 'Email';
$_['entry_docs']        = 'Docs';
$_['entry_password']    = 'Password';
$_['entry_api_key']     = 'Api Key';
$_['entry_api_url']     = 'Api Url';
$_['entry_sources']     = 'Sources';
$_['entry_agent']       = 'Agent';
$_['entry_admin_agent'] = 'Admin Agent';
$_['entry_team']        = 'Team';

$_['text_customer_agent'] = 'Customer Chat Agent';
$_['text_customer_agent_help'] = 'This agent will be used for the customer-facing chat widget on your storefront.';
$_['text_admin_agent'] = 'Admin Chat Agent';
$_['text_admin_agent_help'] = 'This agent will be used in the AI Chat tab for store administration. It should have access to MCP tools for managing products, categories, and manufacturers.';
$_['entry_description'] = 'Description';
$_['entry_status']      = 'Status';
$_['entry_index_out_of_stock'] = 'Index Out of Stock';
$_['entry_index_disabled_products'] = 'Index Disabled Products';
$_['entry_admin_only_access'] = 'Admin Only Access';
$_['entry_agent_prompt']     = 'Agent Prompt';
$_['entry_name']        = 'Name';
$_['entry_codename']    = 'Codename';
$_['entry_prompt']      = 'Prompt';
$_['entry_bestseller_count'] = 'Minimum sales to qualify as Best Seller';
$_['entry_topseller_count'] = 'Minimum sales to qualify as Top Seller';

$_['tab_quick_launch']  = 'Quick Launch';
$_['tab_sources']       = 'Sources';
$_['tab_display']       = 'Display';
$_['tab_general']       = 'General';
$_['tab_catalog']       = 'Agent';

$_['text_important']   = 'Important!';
$_['text_empty_template'] = 'If the product template is empty, indexing will not work.';
$_['text_api_key']      = 'To begin, please create an account on <a href="https://agentfy.ai" target="_blank">Agentfy.ai</a>. Once registered, navigate to the dashboard to generate your <a href="https://agentfy.ai/apiKeys" target="_blank">API Key</a>.';

$_['entry_welcome_message'] = 'Welcome Message';
$_['entry_button_name'] = 'Button Title';
$_['entry_button_icon'] = 'Button Icon';
$_['entry_button_color'] = 'Button Color';
$_['entry_button_size'] = 'Button Size';
$_['entry_button_animation'] = 'Button Animation';
$_['entry_button_type'] = 'Button Type';
$_['entry_button_shadow'] = 'Button Shadow';
$_['entry_button_position_left'] = 'Button Position Left';
$_['entry_button_position_top'] = 'Button Position Top';
$_['entry_button_position_right'] = 'Button Position Right';
$_['entry_button_position_bottom'] = 'Button Position Bottom';
$_['entry_product_template'] = 'Product template';
$_['entry_category_template'] = 'Category template';
$_['entry_manufacturer_template'] = 'Manufacturer template';

$_['text_products']         = 'Products';
$_['text_categories']       = 'Categories';
$_['text_manufacturers']    = 'Manufacturers';

$_['text_subtitle_sources'] = 'Start with Indexing your sources. This will create a new knowledge "<NAME OF STORE>" that will include all the indexed sources';
$_['text_subtitle_agent'] = 'After you have indexed your sources, you can create a new Agent that will automatically have the "<NAME OF KNOWLEDGE>" attached to it or use an already existing agent.';
$_['text_subtitle_display'] = 'You can modify here the look of the "Chat with AI" button on the website.';
$_['text_indexing_not_close'] = 'Please do not close this page. The indexing process may take some time, and closing the page could interrupt it. We appreciate your patience as it completes.';

$_['text_installation_progress'] = 'Indexing in progress, please wait...';

$_['text_modal_title'] = 'Create Agent';
$_['text_modal_team_title'] = 'Create Team';
$_['text_modal_login_title']= 'Login to agentfy.ai';

$_['button_launch'] = 'Agentfy.ai Quick Launch';
$_['button_create_agent'] = 'Create Agent';
$_['button_create_team'] = 'Create Team';
$_['button_close'] = 'Close';
// Error
$_['success_save']		= 'Success: You have modified Agentfy.AI!';
$_['success_launch']		= 'Success: Agentfy.AI is all set up! The last step remains is to syncronise your sources (products, categories, manufacturers) with agentfy.ai service!';
$_['error_permission']  = 'Warning: You do not have permission to modify Agentfy!';
$_['error_name']        = 'Module Name must be between 3 and 64 characters!';
$_['error_api_url']        = 'The \'Api Url\' field is required.';
$_['error_product_template']        = 'The \'Product Template\' field is required. If the product template is empty, indexing will not work.';
$_['error_category_template']        = 'The \'Category Template\' field is required.';
$_['error_manufacturer_template']        = 'The \'Manufacturer Template\' field is required.';
$_['error_team'] = 'The team can not be created';
$_['error_token'] = 'Login credentials are not correct';
$_['error_api_key'] = 'Something happened during API key creation';
$_['error_knowledge'] = 'Something happened during knowledge creation';

// Chat tab
$_['tab_chat']          = 'AI Chat';
$_['text_chat_title']   = 'AI Assistant';
$_['text_chat_subtitle'] = 'Chat with AI to manage your store. You can ask to create, update or delete products, categories and manufacturers.';
$_['text_chat_placeholder'] = 'Type your message... (e.g., "Create a new product called iPhone 15")';
$_['text_chat_send']    = 'Send';
$_['text_chat_examples'] = 'Examples:';
$_['text_chat_example_1'] = 'Show me all products';
$_['text_chat_example_2'] = 'Create a new category "Electronics"';
$_['text_chat_example_3'] = 'Update product ID 40 price to $99.99';
$_['text_chat_example_4'] = 'List all manufacturers';
$_['text_chat_connecting'] = 'Connecting to AI...';
$_['text_chat_error']   = 'Error connecting to chat service';
$_['text_chat_tool_call'] = 'Calling:';
$_['text_chat_no_agent'] = 'Please select an Admin Agent in the Agent tab first to use AI Chat.';

// MCP API
$_['entry_mcp_api_key'] = 'MCP API Key';
$_['text_mcp_api_key_help'] = 'API key for external MCP access. Use this key to connect agentfy.ai or other services to manage your store via MCP protocol.';
$_['text_mcp_endpoint'] = 'MCP Admin Endpoint';
$_['text_mcp_endpoint_help'] = 'Use this URL to connect your store to agentfy.ai MCP server. Add the API key in the X-Api-Key header.';
$_['text_mcp_customer_endpoint'] = 'MCP Customer Endpoint';
$_['text_mcp_customer_endpoint_help'] = 'Use this URL for customer-facing tools (cart, product search, categories). No API key required - uses session for cart operations.';
$_['button_generate_key'] = 'Generate Key';
$_['button_copy'] = 'Copy';
