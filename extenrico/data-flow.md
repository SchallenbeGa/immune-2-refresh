# Data Flow

## 1. Page Analysis Flow

```mermaid
sequenceDiagram
    participant User
    participant Popup
    participant ContentScript
    participant Background
    participant Ollama
    participant IndexedDB

    User->>Popup: Clicks "Analyze Page"
    Popup->>ContentScript: Message: 'extractContent'
    ContentScript->>ContentScript: Clone DOM
    ContentScript->>ContentScript: Readability/Adapters Parse
    ContentScript-->>Popup: Returns Article {title, content, markdown}
    Popup->>Popup: Render Preview
    Popup->>Background: Message: 'addDocument'
    Background->>Ollama: Generate Embeddings (for chunks)
    Ollama-->>Background: Return Embeddings
    Background->>IndexedDB: Store Vectors & Metadata
```

## 2. Chat / RAG Flow

```mermaid
sequenceDiagram
    participant User
    participant Popup
    participant Background
    participant IndexedDB
    participant Ollama

    User->>Popup: Enters Message
    Popup->>Background: Message: 'search' (Query)
    Background->>Ollama: Embed Query
    Ollama-->>Background: Return Embedding
    Background->>IndexedDB: Cosine Similarity Search
    IndexedDB-->>Background: Return Top K Chunks
    Background-->>Popup: Return Context

    Popup->>Popup: Construct Prompt (System + Context + History)
    Popup->>Background: Connect Port ('chat_stream')
    Background->>Ollama: Stream Chat Request
    loop Streaming
        Ollama-->>Background: Chunk
        Background-->>Popup: Chunk
        Popup->>Popup: Append to Chat UI
    end
```
