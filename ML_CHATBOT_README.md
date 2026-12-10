# SPRPTA Chatbot

The Assistant uses the MySQL FAQ knowledge base for authoritative answers.

## FAQ data
- Source: `sql/faqs_400.sql`
- 400 starter questions across 40 intents
- Sinhala + English questions

## Runtime
The chatbot retrieves answers from the MySQL `faqs` table. If the table is empty, the application imports `sql/faqs_400.sql` once in a transaction. Existing FAQ records are left unchanged.

Suggested questions specify their FAQ intent and return the corresponding Sinhala database answer directly. Free-text questions search the same FAQ table before using the optional local AI fallback. Python and Ollama are not required for suggested-question answers.

## Updating FAQ data
Update `sql/faqs_400.sql` for a fresh database. To update an existing database, apply the intended FAQ changes to its `faqs` table; the initial seed is not replayed over existing records.
