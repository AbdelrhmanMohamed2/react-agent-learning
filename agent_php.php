<?php
/**
 * ReAct Agent - PHP Implementation with Comprehensive Debug Logging
 * ==================================================================
 * 
 * A learning project demonstrating the ReAct (Reasoning + Acting) pattern for AI agents.
 * 
 * This implementation uses:
 * - Native PHP with cURL for HTTP requests
 * - OpenRouter API for LLM access (OpenAI-compatible)
 * - Native function calling (tools)
 * - Tavily API for web search
 * 
 * The agent can:
 * 1. Understand complex questions
 * 2. Break them into searchable queries
 * 3. Execute web searches
 * 4. Synthesize comprehensive answers
 * 
 * Debug Output Includes:
 * - Initial user message (JSON formatted)
 * - Each iteration with full request/response cycle
 * - All messages being sent to LLM with role labels
 * - Full LLM response messages (including tool_calls)
 * - Each tool call with ID, name, and arguments
 * - Tool execution results (truncated if long)
 * - API usage statistics (prompt/completion/total tokens)
 * - Final agent response
 * 
 * Key Features:
 * - Uses structured tool_calls from API response
 * - Model natively understands when to call functions
 * - More reliable than text-based parsing
 * - No external frameworks needed (pure PHP)
 * 
 * @author Learning AI Agents
 * @license MIT
 * @link https://github.com/AbdelrhmanMohamed2/react-agent-learning
 */

// ============================================================================
// LOAD ENVIRONMENT VARIABLES
// ============================================================================
function load_env(string $filepath): void {
    if (!file_exists($filepath)) {
        throw new Exception(".env file not found at: {$filepath}");
    }
    
    $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if ((strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) ||
                (strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value) - 1)) {
                $value = substr($value, 1, -1);
            }
            
            $_ENV[$key] = $value;
        }
    }
}

// Load .env file
load_env(__DIR__ . '/.env');


// ============================================================================
// CONFIGURATION
// ============================================================================
const OPENROUTER_API_KEY = null;  // Will be loaded from .env
const OPENROUTER_BASE_URL = 'https://openrouter.ai/api/v1';
const TAVILY_API_KEY = null;      // Will be loaded from .env
const TAVILY_BASE_URL = 'https://api.tavily.com/search';

const DEFAULT_MODEL = 'arcee-ai/trinity-large-preview:free';  // Reliable model with function calling support
const MAX_ITERATIONS = 10;        // Prevent infinite loops
const REQUEST_TIMEOUT = 30;       // 30 seconds

// Site information for OpenRouter (helps with free tier routing)
const SITE_URL = 'https://github.com/AbdelrhmanMohamed2/react-agent-learning';
const APP_NAME = 'ReAct Agent Learning Project';


// ============================================================================
// AGENT CLASS
// ============================================================================
class ReActAgent {
    private string $system_prompt;
    private array $messages = [];
    private string $api_key;
    private string $model;
    private string $tavily_api_key;
    
    /**
     * Initialize the ReAct Agent
     *
     * @param string $system_prompt System prompt to guide agent behavior
     * @param string $model LLM model to use
     */
    public function __construct(string $system_prompt, string $model = DEFAULT_MODEL) {
        $this->system_prompt = $system_prompt;
        $this->model = $model;
        $this->api_key = $_ENV['OPENROUTER_API_KEY'] ?? '';
        $this->tavily_api_key = $_ENV['TAVILY_API_KEY'] ?? '';
        
        if (empty($this->api_key)) {
            throw new Exception('OPENROUTER_API_KEY not found in environment');
        }
        if (empty($this->tavily_api_key)) {
            throw new Exception('TAVILY_API_KEY not found in environment');
        }
    }
    
    /**
     * Run the agent with a user query
     *
     * @param string $user_query The user's question
     * @return string The final response from the LLM
     */
    public function run(string $user_query): string {
        // Initialize messages with user query
        $this->messages = [
            ['role' => 'user', 'content' => $user_query]
        ];
        
        echo "\n" . str_repeat("=", 70) . "\n";
        echo "DEBUG: Initial User Message\n";
        echo str_repeat("=", 70) . "\n";
        echo json_encode($this->messages[0], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        
        $iteration = 0;
        
        while ($iteration < MAX_ITERATIONS) {
            $iteration++;
            echo "\n" . str_repeat("=", 70) . "\n";
            echo "ITERATION {$iteration}\n";
            echo str_repeat("=", 70) . "\n";
            
            try {
                // Step 1: Call LLM and get full response
                $llm_data = $this->call_llm();
                
                $message = $llm_data['choices'][0]['message'];
                
                echo "\n" . str_repeat("-", 70) . "\n";
                echo "DEBUG: LLM Response Message\n";
                echo str_repeat("-", 70) . "\n";
                echo json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
                
                // Add assistant message to conversation
                $this->messages[] = $message;
                
                // Step 2: Check if LLM wants to use tools (native function calling)
                if (isset($message['tool_calls']) && !empty($message['tool_calls'])) {
                    echo "\n✓ LLM requested " . count($message['tool_calls']) . " tool call(s)\n";
                    
                    // Step 3: Execute each tool call
                    foreach ($message['tool_calls'] as $idx => $tool_call) {
                        $tool_name = $tool_call['function']['name'];
                        $tool_args = json_decode($tool_call['function']['arguments'], true);
                        $tool_id = $tool_call['id'];
                        
                        echo "\n" . str_repeat("-", 70) . "\n";
                        echo "DEBUG: Tool Call #{" . ($idx + 1) . "}\n";
                        echo str_repeat("-", 70) . "\n";
                        echo "Tool ID: {$tool_id}\n";
                        echo "Tool Name: {$tool_name}\n";
                        echo "Arguments: " . json_encode($tool_args, JSON_PRETTY_PRINT) . "\n";
                        
                        // Execute the tool
                        $tool_result = $this->execute_tool_by_name($tool_name, $tool_args);
                        
                        echo "\n" . str_repeat("-", 70) . "\n";
                        echo "DEBUG: Tool Result #{" . ($idx + 1) . "}\n";
                        echo str_repeat("-", 70) . "\n";
                        echo substr($tool_result, 0, 500);
                        if (strlen($tool_result) > 500) {
                            echo "\n... [truncated, total length: " . strlen($tool_result) . " chars]";
                        }
                        echo "\n";
                        
                        // Add tool result as a 'tool' role message
                        $tool_message = [
                            'role' => 'tool',
                            'tool_call_id' => $tool_id,
                            'name' => $tool_name,
                            'content' => $tool_result
                        ];
                        $this->messages[] = $tool_message;
                    }
                    
                    echo "\n✓ Tool execution complete. Returning to LLM.\n";
                } else {
                    // No tool calls - agent has finished
                    $content = $message['content'] ?? '';
                    
                    // Debug: Show what we got
                    echo "\n" . str_repeat("=", 70) . "\n";
                    echo "✓ AGENT FINISHED (no more tool calls needed)\n";
                    echo str_repeat("=", 70) . "\n";
                    
                    // Check if content is null vs empty string
                    if ($content === null) {
                        echo "⚠️  Content is NULL\n";
                        echo "Message structure:\n";
                        echo json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
                    } else if ($content === '') {
                        echo "⚠️  Content is EMPTY STRING\n";
                        echo "Message structure:\n";
                        echo json_encode($message, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
                    } else {
                        echo "Final Content:\n{$content}\n";
                    }
                    
                    if (!empty($content)) {
                        return $content;
                    } else {
                        // Try to get content from other possible fields
                        if (isset($message['text'])) {
                            return $message['text'];
                        }
                        return "No final response from model";
                    }
                }
            } catch (Exception $e) {
                echo "\n❌ ERROR: " . $e->getMessage() . "\n";
                return "Error in iteration {$iteration}: " . $e->getMessage();
            }
        }
        
        return "Max iterations reached";
    }
    
    /**
     * Call the LLM via OpenRouter API
     * 
     * @return array The full API response data
     */
    private function call_llm(): array {
        $messages_for_api = $this->prepare_messages_for_api();
        
        $payload = [
            'model' => $this->model,
            'messages' => $messages_for_api,
            'max_tokens' => 2048,
            'tools' => [
                [
                    'type' => 'function',
                    'function' => [
                        'name' => 'tavily_search',
                        'description' => 'Search the web for current information. Use this when you need up-to-date facts, versions, news, or information you don\'t have.',
                        'parameters' => [
                            'type' => 'object',
                            'properties' => [
                                'query' => [
                                    'type' => 'string',
                                    'description' => 'The search query to find information'
                                ]
                            ],
                            'required' => ['query']
                        ]
                    ]
                ]
            ]
        ];
        
        echo "\n" . str_repeat("-", 70) . "\n";
        echo "DEBUG: Request to LLM\n";
        echo str_repeat("-", 70) . "\n";
        echo "Model: {$payload['model']}\n";
        echo "Messages in conversation: " . count($messages_for_api) . "\n";
        echo "Tools defined: " . count($payload['tools']) . "\n\n";
        
        // Debug: Show tool definitions being sent
        echo "Tool Definitions:\n";
        echo json_encode($payload['tools'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
        
        // Show all messages being sent
        foreach ($messages_for_api as $idx => $msg) {
            echo "Message " . ($idx + 1) . " [{$msg['role']}]:\n";
            if (isset($msg['content'])) {
                $content = $msg['content'];
                if (strlen($content) > 200) {
                    echo substr($content, 0, 200) . "...\n";
                } else {
                    echo $content . "\n";
                }
            }
            if (isset($msg['tool_call_id'])) {
                echo "  [Tool response for: {$msg['tool_call_id']}]\n";
            }
            echo "\n";
        }
        
        // Retry logic for transient errors
        $max_retries = 3;
        $retry_delay = 2; // seconds
        $response = null;
        $last_error = null;
        
        for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
            try {
                if ($attempt > 1) {
                    echo "\n🔄 Retry attempt {$attempt}/{$max_retries} (waiting {$retry_delay}s)...\n";
                    sleep($retry_delay);
                    $retry_delay *= 2; // Exponential backoff
                }
                
                // OpenRouter-specific headers to improve routing and free tier access
                $openrouter_headers = [
                    'HTTP-Referer: ' . SITE_URL,
                    'X-Title: ' . APP_NAME
                ];
                
                $response = $this->make_api_call(
                    OPENROUTER_BASE_URL . '/chat/completions',
                    'POST',
                    json_encode($payload),
                    $this->api_key,
                    $openrouter_headers
                );
                
                // If we got a response, break out of retry loop
                if (!empty($response)) {
                    break;
                }
            } catch (Exception $e) {
                $last_error = $e;
                // Only retry on 500 errors (server errors)
                if (strpos($e->getMessage(), 'HTTP Error 5') === false) {
                    // Not a 500 error, throw immediately
                    throw $e;
                }
                // Otherwise, continue to next retry attempt
                if ($attempt < $max_retries) {
                    echo "❌ " . $e->getMessage() . " - will retry...\n";
                } else {
                    echo "❌ " . $e->getMessage() . " - max retries reached\n";
                    throw $e;
                }
            }
        }
        
        if (empty($response)) {
            throw new Exception("Empty response from LLM API after {$max_retries} attempts");
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            throw new Exception("Invalid JSON response from API");
        }
        
        if (isset($data['error'])) {
            throw new Exception("OpenRouter API Error: " . $data['error']['message']);
        }
        
        if (!isset($data['choices']) || empty($data['choices'])) {
            throw new Exception("No choices in API response");
        }
        
        // Debug: Show API usage stats
        if (isset($data['usage'])) {
            echo str_repeat("-", 70) . "\n";
            echo "API Usage Stats:\n";
            echo "  Prompt tokens: " . ($data['usage']['prompt_tokens'] ?? 'N/A') . "\n";
            echo "  Completion tokens: " . ($data['usage']['completion_tokens'] ?? 'N/A') . "\n";
            echo "  Total tokens: " . ($data['usage']['total_tokens'] ?? 'N/A') . "\n";
        }
        
        // Debug: Show full API response structure
        echo str_repeat("-", 70) . "\n";
        echo "DEBUG: Full API Response Structure\n";
        echo str_repeat("-", 70) . "\n";
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        
        return $data;
    }
    
    /**
     * Execute a tool by name with arguments
     * 
     * @param string $tool_name The name of the tool to execute
     * @param array $args The arguments to pass to the tool
     * @return string The tool execution result
     */
    private function execute_tool_by_name(string $tool_name, array $args): string {
        if ($tool_name === 'tavily_search') {
            $query = $args['query'] ?? '';
            return $this->tavily_search($query);
        }
        
        return "Tool '{$tool_name}' not recognized";
    }
    
    /**
     * Tavily Search Tool
     * 
     * @param string $query The search query
     * @return string Formatted search results
     */
    private function tavily_search(string $query): string {
        echo "\n    Executing Tavily Search...\n";
        echo "    Query: \"{$query}\"\n";
        
        $payload = [
            'api_key' => $this->tavily_api_key,
            'query' => $query,
            'max_results' => 4
        ];
        
        echo "    Calling Tavily API...\n";
        
        $response = $this->make_api_call(
            TAVILY_BASE_URL,
            'POST',
            json_encode($payload)
        );
        
        $data = json_decode($response, true);
        
        if (isset($data['error'])) {
            echo "    ❌ Error: " . $data['error'] . "\n";
            return "Error searching: " . $data['error'];
        }
        
        echo "    ✓ Received " . (count($data['results'] ?? [])) . " results\n";
        
        // Format search results concisely
        $results = [];
        if (isset($data['results'])) {
            foreach ($data['results'] as $idx => $result) {
                $title = $result['title'] ?? 'No title';
                $content = $result['content'] ?? '';
                $url = $result['url'] ?? '';
                
                // Truncate long content
                if (strlen($content) > 300) {
                    $content = substr($content, 0, 300) . '...';
                }
                
                $results[] = sprintf(
                    "[%d] %s\n%s\nURL: %s",
                    $idx + 1,
                    $title,
                    $content,
                    $url
                );
            }
        }
        
        return implode("\n\n", $results);
    }
    
    /**
     * Prepare messages for API call with system prompt
     */
    private function prepare_messages_for_api(): array {
        $messages = [];
        
        // Add system message
        $messages[] = [
            'role' => 'system',
            'content' => $this->system_prompt
        ];
        
        // Add conversation messages
        $messages = array_merge($messages, $this->messages);
        
        return $messages;
    }
    
    /**
     * Make HTTP API call
     */
    private function make_api_call(
        string $url,
        string $method = 'GET',
        string $body = '',
        string $auth_token = '',
        array $extra_headers = []
    ): string {
        $ch = curl_init($url);
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, REQUEST_TIMEOUT);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        
        $headers = [
            'Content-Type: application/json'
        ];
        
        if (!empty($auth_token)) {
            $headers[] = "Authorization: Bearer {$auth_token}";
        }
        
        // Add any extra headers
        $headers = array_merge($headers, $extra_headers);
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if (!empty($body)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("CURL Error: {$error}");
        }
        
        if ($http_code !== 200) {
            // Try to parse error message from response
            $error_details = $response ? json_decode($response, true) : null;
            $error_message = $error_details['error']['message'] ?? 'Unknown error';
            throw new Exception("HTTP Error {$http_code}: {$error_message}");
        }
        
        return $response ?: '';
    }
}


// ============================================================================
// MAIN EXECUTION
// ============================================================================
try {
    // System prompt for the agent
    $system_prompt = <<<PROMPT
You are a smart research assistant. Use the search engine to look up information.
You are allowed to make multiple calls (either together or in sequence).
Only look up information when you are sure of what you want.
If you need to look up some information before asking a follow up question, you are allowed to do that!
PROMPT;

    // Initialize agent with optional model override from environment
    $model = $_ENV['OPENROUTER_MODEL'] ?? DEFAULT_MODEL;
    $agent = new ReActAgent($system_prompt, $model);
    
    echo "Using model: {$model}\n";
    echo str_repeat("=", 70) . "\n";
    
    // Get user input from CLI
    echo "Enter your query: ";
    $user_input = trim(fgets(STDIN));
    
    if (empty($user_input)) {
        echo "No query provided.\n";
        exit(1);
    }
    
    // Run agent
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "🚀 RUNNING AGENT\n";
    echo str_repeat("=", 70) . "\n";
    
    $response = $agent->run($user_input);
    
    // Display final response
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "📝 FINAL RESPONSE\n";
    echo str_repeat("=", 70) . "\n";
    echo $response . "\n";
    echo str_repeat("=", 70) . "\n";
    
} catch (Exception $e) {
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "❌ ERROR\n";
    echo str_repeat("=", 70) . "\n";
    echo $e->getMessage() . "\n";
    exit(1);
}
?>
