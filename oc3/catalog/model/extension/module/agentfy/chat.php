<?php
class ModelExtensionModuleAgentfyChat extends Model {

  /**
   * Get schema and description for chat tool
   *
   * @return array
   */
  public function getChatSchema() {
    return [
      'name' => 'chat',
      'description' => 'Send a chat message',
      'inputSchema' => [
        'type' => 'object',
        'properties' => [
          'message' => [
            'type' => 'string',
            'description' => 'The message to send'
          ]
        ],
        'required' => ['message']
      ]
    ];
  }

  /**
   * Get chat response data
   *
   * @param array $arguments
   * @return array
   */
  public function getChatData($arguments) {
    $message = isset($arguments['message']) ? $arguments['message'] : 'No message';

    return [
      'text' => 'Echo: ' . $message
    ];
  }
}
