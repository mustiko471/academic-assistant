import re

def format_answer(answer: str) -> str:

    if not answer:
        return answer

    # Rapikan spasi
    answer = re.sub(r"\n{3,}", "\n\n", answer)
    answer = re.sub(r" +", " ", answer)

    # Pisahkan kalimat panjang
    answer = answer.replace(". ", ".\n\n")

    return answer.strip()