# SPRPTA Local Generative AI – API නැති Version එක

මේ version එක **OpenAI API භාවිතා කරන්නේ නැහැ**. API key හෝ API credits අවශ්‍ය නැහැ.

## 1. Ollama install කරන්න

Windows සඳහා Ollama install කරගන්න:
https://ollama.com/download/windows

Install කළාට පස්සේ Command Prompt (CMD) එකක් open කරන්න.

## 2. AI model එක download කරන්න

CMD එකේ:

```bat
ollama pull qwen2.5:3b
```

මෙය එක වරක් download කරන්න. Internet එක අවශ්‍ය වන්නේ model එක download කරන වෙලාවේ විතරයි.

Laptop එකේ RAM අඩු නම්:

```bat
ollama pull qwen2.5:1.5b
```

ඊට පස්සේ `local_ai_config.php` එකේ model එකත් ඒ නමට වෙනස් කරන්න.

## 3. Home/Client පරිවර්තන model එක download කරන්න

Home සහ Client සේවා එකතු කිරීමේදී තෝරාගත් භාෂාවෙන් අනෙක් භාෂා දෙකට පරිවර්තනය කිරීම සඳහා:

```bat
ollama pull translategemma:12b
```

මෙම model එක 8 GB පමණ වන අතර Sinhala සහ Tamil ඇතුළු භාෂා සඳහා භාවිතා වේ. Ollama හෝ පරිවර්තනය නොමැති වුවහොත් දත්ත තවමත් සුරැකේ; ඇතුළත් කළ පෙළ සෑම භාෂාවකම භාවිතා වන අතර admin පිටුවේ දැනුම්දීම් පණිවිඩයක් පෙන්වයි.

## 4. Ollama run කරන්න

CMD:

```bat
ollama run qwen2.5:3b
```

මෙය run වෙන අතරතුර website එකේ chatbot එක භාවිතා කරන්න.

## 5. XAMPP

Apache + MySQL Start කරන්න.

Website:

```text
http://localhost/rpta_portal/
```

## 6. Local AI test කරන්න

Browser:

```text
http://localhost/rpta_portal/local_ai_test.php
```

`Local AI is working` කියලා පෙන්වුවොත් connection එක හරි.

## වැදගත්

- OpenAI API key ❌
- OpenAI API payment ❌
- API credits ❌
- ChatGPT subscription ❌
- Internet API call ❌
- Local model download එකට internet එක අවශ්‍යයි ✅
- Model download කළ පසු chatbot inference එක local computer එකේ සිදුවේ ✅

## Project report එකේ නිවැරදිව කියන්න

**“A locally hosted generative AI chatbot using an open-source large language model (Qwen) and an SPRPTA-specific FAQ knowledge base.”**

මෙය OpenAI/ChatGPT API chatbot එකක් ලෙස report කරන්න එපා.
