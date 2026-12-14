<?php
// Local Generative AI settings.
// Uses Ollama running on YOUR computer. No OpenAI API key/payment required.
const LOCAL_AI_URL = 'http://127.0.0.1:11434/api/generate';
const LOCAL_AI_MODEL = 'qwen2.5:3b';
// Keep Home/Client translations separate from the chatbot's response model.
const LOCAL_TRANSLATION_URL = 'http://127.0.0.1:11434/api/chat';
const LOCAL_TRANSLATION_MODEL = 'translategemma:12b';
?>
