# 🤖 ReAct Agent - Learning Project

A hands-on learning project implementing **ReAct (Reasoning + Acting) agents** in both Python and PHP. This project demonstrates how to build AI agents that can reason about problems and take actions using tools.

## 📚 What I'm Learning

- **ReAct Pattern**: How AI agents combine reasoning and action-taking
- **Function Calling**: Using OpenAI's function calling API with language models
- **Tool Integration**: Connecting LLMs with external tools (web search)
- **Agent Loops**: Implementing iterative reasoning cycles
- **Multi-language Implementation**: Building the same agent in Python and PHP

## 🎯 Project Overview

This project implements a research assistant agent that can:
- Understand complex questions
- Break them down into searchable queries
- Use web search to find information
- Synthesize answers from multiple sources
- Handle multi-step reasoning tasks

### Architecture

```
User Question
     ↓
  LLM Reasoner
     ↓
  Tool Calls? → Yes → Execute Tools → Return Results → Loop back
     ↓ No
  Final Answer
```

## 🚀 Features

- ✅ **ReAct Agent Pattern** - Implements Reasoning + Acting paradigm
- ✅ **Web Search Integration** - Uses Tavily API for real-time information
- ✅ **Native Function Calling** - Uses OpenAI's structured function calling
- ✅ **Multi-turn Conversations** - Maintains context across multiple tool uses
- ✅ **Detailed Debug Logging** - See exactly what the agent is thinking
- ✅ **Two Implementations** - Python (LangChain) and PHP (native)

## 🛠️ Tech Stack

### Python Version
- **LangChain** - Agent framework
- **LangGraph** - State machine for agent flow
- **OpenRouter** - Access to multiple LLM providers
- **Tavily** - Web search API

### PHP Version
- **Native PHP** - No heavy frameworks needed
- **OpenRouter API** - Direct HTTP calls
- **Function Calling** - OpenAI-compatible API

## 📋 Prerequisites

- **Python 3.8+** (for Python version)
- **PHP 8.0+** (for PHP version)
- **OpenRouter API Key** - [Get one here](https://openrouter.ai/)
- **Tavily API Key** - [Get one here](https://tavily.com/)

## 🔧 Installation

### 1. Clone the Repository

```bash
git clone https://github.com/AbdelrhmanMohamed2/react-agent-learning.git
cd react-agent-learning
```

### 2. Set Up Environment Variables

Copy the example environment file:

```bash
cp .env.example .env
```

Edit `.env` and add your API keys:

```env
OPENROUTER_API_KEY=your_actual_openrouter_key
TAVILY_API_KEY=your_actual_tavily_key
OPENROUTER_MODEL=arcee-ai/trinity-large-preview:free  # Optional: customize model
```

### 3. Python Setup

Install Python dependencies:

```bash
pip install -r requirements.txt
```

### 4. PHP Setup

Install PHP dependencies (for dotenv loading):

```bash
composer install
```

## 🎮 Usage

### Python Agent

```bash
python agent_python.py
```

**Example:**
```
Enter your query: What is the latest version of Python and what are its new features?
```

The agent will:
1. Search for current Python version
2. Search for new features
3. Synthesize a comprehensive answer

### PHP Agent

```bash
php agent_php.php
```

The PHP version works identically to the Python version but includes detailed debug output showing:
- Every request to the LLM
- Tool calls with arguments
- Search results
- Token usage statistics

## 📊 Debug Mode

Both implementations include comprehensive logging:

- **Python**: Shows tool calls and results
- **PHP**: Shows complete request/response cycle with JSON payloads

## 🎓 Learning Resources

### Key Concepts

1. **ReAct Pattern** ([Paper](https://arxiv.org/abs/2210.03629))
   - Combines reasoning traces and task-specific actions
   - Allows LLMs to interact with external environments

2. **Function Calling**
   - How LLMs can call structured functions
   - Tool schema definitions
   - Parsing and executing tool calls

3. **Agent State Management**
   - Maintaining conversation history
   - Tool result integration
   - Multi-turn reasoning loops

### Code Structure

#### Python Version (`agent_python.py`)
```python
class Agent:
    def __init__():        # Initialize with model and tools
    def call_llm():        # Send messages to LLM
    def should_continue(): # Check for tool calls
    def take_action():     # Execute tools
```

#### PHP Version (`agent_php.php`)
```php
class ReActAgent:
    function run():                  # Main agent loop
    function call_llm():             # Call OpenRouter API
    function execute_tool_by_name(): # Execute tools
    function tavily_search():        # Web search tool
```

## 🔍 Example Queries

Try these example queries to see the agent in action:

### Simple Fact-Finding
```
Who won the 2024 Super Bowl?
```

### Multi-Step Reasoning
```
Who won the 2024 Super Bowl? In what state is the team located? What is the GDP of that state?
```

### Current Information
```
What is the latest version of Laravel and what are the major changes?
```

### Comparison Queries
```
Compare the latest features in Python 3.12 vs Python 3.11
```

## 📁 Project Structure

```
langChainTest/
├── agent_python.py      # Python implementation (LangChain)
├── agent_php.php        # PHP implementation (native)
├── requirements.txt     # Python dependencies
├── composer.json        # PHP dependencies (optional)
├── .env.example         # Environment template
├── .env                 # Your API keys (not in git)
├── .gitignore          # Git ignore rules
└── README.md           # This file
```

## 🤝 Contributing

This is a learning project! Feel free to:
- Fork and experiment
- Suggest improvements
- Share your learnings
- Report issues

## 📝 What I Learned

### Key Takeaways

1. **Agent Design**: How to structure autonomous AI agents
2. **Tool Integration**: Connecting LLMs with external APIs
3. **State Management**: Maintaining context across iterations
4. **Error Handling**: Dealing with API failures and edge cases
5. **Multi-language Development**: Implementing same logic in different languages

### Challenges Overcome

- Understanding function calling vs text-based tool use
- Managing conversation state in stateless HTTP calls
- Debugging LLM reasoning patterns
- Optimizing token usage
- Handling asynchronous tool execution

## 📖 References

- [ReAct Paper](https://arxiv.org/abs/2210.03629) - Original research paper
- [LangChain Documentation](https://python.langchain.com/) - Python framework
- [OpenRouter Docs](https://openrouter.ai/docs) - LLM API provider
- [Tavily API](https://docs.tavily.com/) - Search API
- [OpenAI Function Calling](https://platform.openai.com/docs/guides/function-calling) - Function calling guide

## ⚠️ Important Notes

- **API Keys**: Never commit your `.env` file
- **Costs**: Be aware that API calls cost money
- **Rate Limits**: Respect API rate limits
- **Error Handling**: The code includes basic error handling but can be improved

## 📧 Contact

Questions or feedback? Feel free to open an issue!

## 📄 License

MIT License - Feel free to use this for learning!

---

**Happy Learning! 🚀**

Built with ❤️ while learning about AI agents
