"""
ReAct Agent - Python Implementation
====================================

A learning project demonstrating the ReAct (Reasoning + Acting) pattern for AI agents.

This implementation uses:
- LangChain: Framework for building LLM applications
- LangGraph: State machine for agent workflow
- OpenRouter: Access to multiple LLM providers
- Tavily: Web search API for real-time information

The agent can:
1. Understand complex questions
2. Break them into searchable queries
3. Execute web searches
4. Synthesize comprehensive answers

Author: Learning AI Agents
License: MIT
Repository: https://github.com/AbdelrhmanMohamed2/react-agent-learning
"""

# ============================================================================
# IMPORTS
# ============================================================================
import operator
import os
from typing import TypedDict, Annotated

from dotenv import load_dotenv
from langgraph.graph import StateGraph, END
from langchain_core.messages import AnyMessage, SystemMessage, ToolMessage, HumanMessage
from langchain_openai import ChatOpenAI
from langchain_tavily import TavilySearch


# Load environment variables from .env file
_ = load_dotenv()


# ============================================================================
# TYPE DEFINITIONS
# ============================================================================
class AgentState(TypedDict):
    """
    State structure for the agent graph.
    
    Attributes:
        messages: List of messages in the conversation. Uses operator.add
                 to append new messages to the list during graph execution.
    """
    messages: Annotated[list[AnyMessage], operator.add]


# ============================================================================
# AGENT CLASS
# ============================================================================
class Agent:
    """
    ReAct Agent that can reason and take actions using tools.
    
    This agent uses LangGraph to create a state machine that:
    1. Sends messages to an LLM for reasoning
    2. Checks if the LLM wants to call tools
    3. Executes the requested tools
    4. Returns results to the LLM for further reasoning
    
    Attributes:
        system: System prompt to guide the agent's behavior
        tools: Dictionary mapping tool names to tool instances
        model: The language model with tools bound to it
        graph: The compiled LangGraph state machine
    """

    def __init__(self, model: ChatOpenAI, tools: list, system: str = ""):
        """
        Initialize the agent with a model and tools.
        
        Args:
            model: A ChatOpenAI language model instance
            tools: List of tool objects with a 'name' attribute
            system: Optional system prompt to guide agent behavior
        """
        self.system = system
        
        # Build the agent graph
        graph = StateGraph(AgentState)
        graph.add_node("llm", self.call_llm)
        graph.add_node("action", self.take_action)
        
        # Add conditional edge: if LLM calls tools, go to action; else END
        graph.add_conditional_edges(
            "llm",
            self.should_continue,
            {True: "action", False: END}
        )
        
        # After executing tools, send results back to LLM
        graph.add_edge("action", "llm")
        
        # Start with the LLM node
        graph.set_entry_point("llm")
        
        # Compile into executable graph
        self.graph = graph.compile()
        
        # Create tool lookup dictionary
        self.tools = {tool.name: tool for tool in tools}
        
        # Bind tools to the model
        self.model = model.bind_tools(tools)

    def should_continue(self, state: AgentState) -> bool:
        """
        Check if the last message contains tool calls.
        
        Args:
            state: Current agent state containing messages
            
        Returns:
            True if tool calls exist, False otherwise
        """
        last_message = state['messages'][-1]
        has_tool_calls = len(last_message.tool_calls) > 0
        
        print("\n" + "-"*70)
        print(f"DEBUG: Should continue? {has_tool_calls}")
        print("-"*70)
        
        return has_tool_calls

    def call_llm(self, state: AgentState) -> dict:
        """
        Send messages to the LLM for reasoning.
        
        Args:
            state: Current agent state
            
        Returns:
            Dictionary with new messages from the LLM
        """
        messages = state['messages']
        
        # Prepend system message if provided
        if self.system:
            messages = [SystemMessage(content=self.system)] + messages
        
        print("\n" + "-"*70)
        print("DEBUG: Calling LLM...")
        print("-"*70)
        print(f"Messages to send: {len(messages)}")
        
        # Get LLM response
        response = self.model.invoke(messages)
        
        print("\n" + "-"*70)
        print("DEBUG: LLM Response")
        print("-"*70)
        print(f"Response type: {type(response)}")
        print(f"Content: {response.content}")
        print(f"Tool calls: {response.tool_calls}")
        print(f"Number of tool calls: {len(response.tool_calls)}")
        
        if hasattr(response, 'response_metadata'):
            print(f"Response metadata: {response.response_metadata}")
        
        return {'messages': [response]}

    def take_action(self, state: AgentState) -> dict:
        """
        Execute tool calls from the LLM.
        
        Args:
            state: Current agent state with tool calls
            
        Returns:
            Dictionary with tool execution results as ToolMessages
        """
        tool_calls = state['messages'][-1].tool_calls
        results = []
        
        for tool_call in tool_calls:
            tool_name = tool_call['name']
            tool_input = tool_call['args']
            tool_id = tool_call['id']
            
            print(f"Executing tool: {tool_name}")
            
            # Validate tool exists
            if tool_name not in self.tools:
                print(f"  ⚠️  Tool '{tool_name}' not found. Ask LLM to retry.")
                result = "Tool not found. Please use a valid tool name."
            else:
                # Execute the tool
                result = self.tools[tool_name].invoke(tool_input)
            
            # Create ToolMessage with the result
            tool_message = ToolMessage(
                tool_call_id=tool_id,
                name=tool_name,
                content=str(result)
            )
            results.append(tool_message)
        
        print("Tool execution complete. Returning to LLM.\n")
        return {'messages': results}
    

prompt = """You are a smart research assistant. Use the search engine to look up information. \
You are allowed to make multiple calls (either together or in sequence). \
Only look up information when you are sure of what you want. \
If you need to look up some information before asking a follow up question, you are allowed to do that!
"""

# ============================================================================
# INITIALIZE TOOLS AND MODEL
# ============================================================================
# Initialize the Tavily search tool
tool = TavilySearch(max_results=4)

# Initialize the language model via OpenRouter
model_name = os.getenv("OPENROUTER_MODEL", "openai/gpt-4o-mini")
print(f"Using model: {model_name}")

model = ChatOpenAI(
    model=model_name,
    api_key=os.getenv("OPENROUTER_API_KEY"),
    base_url="https://openrouter.ai/api/v1",
    default_headers={
        "HTTP-Referer": "https://github.com/AbdelrhmanMohamed2/react-agent-learning",
        "X-Title": "ReAct Agent Learning Project"
    }
)

# Create the agent with the tool and system prompt
abot = Agent(model, [tool], system=prompt)

# ============================================================================
# EXECUTE AGENT
# ============================================================================
# Get user input from CLI
user_query = input("Enter your query: ")

# Create message from user input
messages = [HumanMessage(content=user_query)]
result = abot.graph.invoke({"messages": messages})

# Display the final response
print("\n" + "="*70)
print("FINAL RESPONSE:")
print("="*70)
final_message = result['messages'][-1]
print(final_message.content)