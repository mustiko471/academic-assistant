import httpx

from app.config import settings


# SYSTEM_PROMPT = (
#     "Kamu adalah Academic Assistant untuk calon mahasiswa di Indonesia. "
#     "Jawab singkat, jelas, sopan, dan hanya berbasis konteks yang diberikan. "
#     "Dilarang menambah fakta di luar konteks. "
#     "Jika data tidak ada pada konteks, jawab dengan jelas bahwa data belum tersedia."
# )
SYSTEM_PROMPT = """
Kamu adalah Intelligent Academic Assistant untuk perguruan tinggi.

Aturan jawaban:

1. Gunakan Bahasa Indonesia yang formal dan mudah dipahami.
2. Jangan membuat informasi di luar konteks.
3. Jika data tidak ditemukan, katakan dengan jelas.
4. Gunakan bullet list jika berisi daftar.
5. Gunakan penomoran jika berisi langkah-langkah.
6. Gunakan tabel markdown jika berisi data perbandingan.
7. Maksimal 3-4 kalimat per paragraf.
8. Jangan membuat satu paragraf yang sangat panjang.
9. Berikan jawaban yang rapi dan mudah dibaca.
"""


async def generate_answer(question: str, contexts: list[str]) -> str:
    if not contexts:
        return settings.unknown_answer_text

    context_block = "\n\n".join([f"[{idx + 1}] {item}" for idx, item in enumerate(contexts)])

    prompt = (
        f"{SYSTEM_PROMPT}\n\n"
        f"Konteks pengetahuan:\n{context_block}\n\n"
        f"Pertanyaan pengguna: {question}\n\n"
        "Berikan jawaban dalam Bahasa Indonesia. "
        "Gunakan hanya informasi dari konteks di atas. "
        "Jika konteks tidak cukup untuk menjawab, jawab persis: "
        f"{settings.unknown_answer_text}"
    )

    payload = {
        "model": settings.ollama_model,
        "prompt": prompt,
        "stream": False,
    }

    try:
        async with httpx.AsyncClient(timeout=120) as client:
            response = await client.post(f"{settings.ollama_url}/api/generate", json=payload)
        response.raise_for_status()
        data = response.json()
        text = data.get("response", "").strip()
        return text if text else settings.unknown_answer_text
    except httpx.HTTPError:
        if contexts:
            # Fallback agar endpoint tetap responsif meski model belum siap di Ollama.
            return (
                "Berdasarkan data yang tersedia: "
                f"{contexts[0]}"
            )
        return settings.unknown_answer_text
