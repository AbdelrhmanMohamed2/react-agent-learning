# Quick Start Guide

Get up and running with the ReAct Agent in 5 minutes!

## 1. Get API Keys

### OpenRouter (Required)
1. Go to [OpenRouter](https://openrouter.ai/)
2. Sign up for a free account
3. Navigate to [Keys](https://openrouter.ai/keys)
4. Create a new API key
5. Copy your key

### Tavily (Required)
1. Go to [Tavily](https://tavily.com/)
2. Sign up for a free account
3. Navigate to API keys section
4. Copy your API key

## 2. Set Up the Project

```bash
# Clone the repository
git clone https://github.com/AbdelrhmanMohamed2/react-agent-learning.git
cd react-agent-learning

# Copy environment template
cp .env.example .env

# Edit .env and add your API keys
# Use your favorite text editor
nano .env  # or vim, code, notepad, etc.
```

Your `.env` file should look like:
```env
OPENROUTER_API_KEY=sk-or-v1-xxxxx
TAVILY_API_KEY=tvly-xxxxx
OPENROUTER_MODEL=openai/gpt-4o-mini
```

## 3. Install Dependencies

### For Python:
```bash
pip install -r requirements.txt
```

### For PHP:
```bash
composer install
```

## 4. Run Your First Agent!

### Python Version:
```bash
python agent_python.py
```

### PHP Version (with debug output):
```bash
php agent_php.php
```

## 5. Try Example Queries

Start with simple questions:
```
Who won the 2024 Super Bowl?
```

Then try multi-step reasoning:
```
Who won the 2024 Super Bowl? What state is the team from? What is that state's population?
```

## 📖 Next Steps

- Read the full [README.md](README.md) for detailed documentation
- Explore the code to understand how agents work
- Modify the system prompt to change agent behavior
- Add your own tools and capabilities

## ❓ Troubleshooting

### "API Key not found"
- Make sure your `.env` file exists
- Check that API keys are correctly copied
- Ensure no extra spaces or quotes

### "Module not found" (Python)
- Run `pip install -r requirements.txt` again
- Consider using a virtual environment

### "Empty response from model"
- Check your OpenRouter API key is valid
- Verify you have credits/access
- Try a different model in `.env`

### Need Help?
Open an issue on GitHub!

## 🎯 Learning Tips

1. **Start Simple**: Run with basic queries first
2. **Read the Debug Output**: PHP version shows everything
3. **Experiment**: Change the system prompt
4. **Compare**: Run same query in both Python and PHP
5. **Break Things**: Best way to learn!

Happy Learning! 🚀
