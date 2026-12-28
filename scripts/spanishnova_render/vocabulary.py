from html import escape


def validate_vocabulary_data(data):
    if not isinstance(data, dict):
        raise SystemExit("vocabulary content-data must be an object")
    if not str(data.get("intro", "")).strip():
        raise SystemExit("vocabulary content-data intro must be a non-empty string")
    if not section_groups(data):
        raise SystemExit("vocabulary content-data must include vocabulary, categories, sections, or word_groups")


def section_groups(data):
    for key in ["vocabulary", "categories", "sections", "word_groups"]:
        value = data.get(key)
        if isinstance(value, list) and value:
            return value
    return []


def title_for(row, data):
    return str(data.get("title") or row.get("public_title") or row.get("base_slug") or "").strip()


def section_title(section):
    return str(section.get("heading") or section.get("title") or section.get("category") or "Vocabulary").strip()


def section_items(section):
    items = section.get("items") or section.get("words") or section.get("terms") or []
    return items if isinstance(items, list) else []


def item_spanish(item):
    if isinstance(item, str):
        return item
    return str(item.get("spanish") or item.get("term") or item.get("word") or item.get("phrase") or "").strip()


def item_english(item):
    if isinstance(item, str):
        return ""
    return str(item.get("english") or item.get("translation") or item.get("meaning") or "").strip()


def pair_markdown(item):
    spanish = item_spanish(item)
    english = item_english(item)
    if english:
        return f"- **{spanish}** – {english}"
    return f"- **{spanish}**"


def pair_html(item):
    spanish = escape(item_spanish(item))
    english = escape(item_english(item))
    if english:
        return f"    <li><strong>{spanish}</strong> – {english}</li>"
    return f"    <li><strong>{spanish}</strong></li>"


def sentence_items(data):
    for key in ["phrases", "sentences", "common_phrases"]:
        value = data.get(key)
        if isinstance(value, list) and value:
            return key, value
    return None, []


def exercise_groups(data):
    exercises = data.get("exercises")
    if not isinstance(exercises, dict):
        return []
    return [(key, value) for key, value in exercises.items() if isinstance(value, list) and value]


def exercise_title(key, data):
    custom_titles = data.get("exercise_titles")
    if isinstance(custom_titles, dict) and custom_titles.get(key):
        return str(custom_titles[key])
    titles = {
        "select": "Elegir – Choose",
        "complete": "Completar – Complete",
        "translate": "Traducir – Translate",
    }
    if key in titles:
        return titles[key]
    return key.replace("_", " ").title()


def render_markdown(row, data):
    lines = [
        f"# {title_for(row, data)}",
        "",
        str(data["intro"]).strip(),
        "",
    ]

    for section in section_groups(data):
        lines += [f"## {section_title(section)}", ""]
        for item in section_items(section):
            lines.append(pair_markdown(item))
        lines.append("")

    _, phrases = sentence_items(data)
    if phrases:
        lines += ["## Frases comunes – Common phrases", ""]
        for item in phrases:
            lines.append(pair_markdown(item))
        lines.append("")

    fun_phrase = data.get("fun_phrase")
    if isinstance(fun_phrase, dict) and item_spanish(fun_phrase):
        lines += ["## Frase divertida – Fun phrase", "", pair_markdown(fun_phrase).removeprefix("- "), ""]

    groups = exercise_groups(data)
    if groups:
        lines += ["## Ejercicios – Exercises", ""]
        for group_name, items in groups:
            lines += [f"### {exercise_title(group_name, data)}", ""]
            for index, item in enumerate(items, start=1):
                if isinstance(item, dict):
                    prompt = str(item.get("prompt") or item.get("english") or item.get("spanish") or "").strip()
                    answer = str(item.get("answer") or item.get("translation") or "").strip()
                else:
                    prompt = str(item).strip()
                    answer = ""
                lines.append(f"{index}. {prompt}")
                if isinstance(item, dict):
                    for position, option in enumerate(item.get("options", [])):
                        lines.append(f"   - {chr(97 + position)}) {option}")
                lines.append("")
                if answer:
                    lines += [f"   {answer}", ""]

    tasks = data.get("tasks")
    if isinstance(tasks, list) and tasks:
        lines += ["### Ahora tú – Your turn", ""]
        lines += [f"- **{task['label']}:** {task['text']}" for task in tasks]
        lines.append("")

    questions = data.get("questions")
    if isinstance(questions, list) and questions:
        lines += ["## Preguntas – Questions", ""]
        for index, question in enumerate(questions, start=1):
            lines.append(f"{index}. {question}")
        lines.append("")

    return "\n".join(lines).rstrip() + "\n"


def render_word_group(section_id, heading, items):
    """One visual standard: the theme turns an h2 followed by a plain list into the bilingual table."""
    return ["", f'<section class="sn-vocab-section" id="{section_id}">', f"  <h2>{escape(heading)}</h2>", "  <ul>",
            *[pair_html(item) for item in items], "  </ul>", "</section>"]


def render_html(row, data):
    parts = [
        f'<p class="sn-intro">{escape(str(data["intro"]).strip())}</p>',
    ]
    for index, section in enumerate(section_groups(data), start=1):
        parts += render_word_group(f"vocabulary-{index}", section_title(section), section_items(section))

    _, phrases = sentence_items(data)
    if phrases:
        parts += render_word_group("common-phrases", "Frases comunes – Common phrases", phrases)

    fun_phrase = data.get("fun_phrase")
    if isinstance(fun_phrase, dict) and item_spanish(fun_phrase):
        parts += [
            "",
            '<section id="fun-phrase">',
            "  <h2>Frase divertida – Fun phrase</h2>",
            f"  <p>{pair_html(fun_phrase).strip()[4:-5]}</p>",
            "</section>",
        ]

    groups = exercise_groups(data)
    if groups:
        parts += ["", '<section id="exercises" class="sn-vocab-grid-exercises">', "  <h2>Ejercicios – Exercises</h2>"]
        for group_name, items in groups:
            parts += [f"  <h3>{escape(exercise_title(group_name, data))}</h3>", '  <ol class="exercise-list">']
            for item in items:
                if isinstance(item, dict):
                    prompt = escape(str(item.get("prompt") or item.get("english") or item.get("spanish") or "").strip())
                    answer = escape(str(item.get("answer") or item.get("translation") or "").strip())
                else:
                    prompt = escape(str(item).strip())
                    answer = ""
                details = f"<details><summary>Respuesta</summary><p>{answer}</p></details>" if answer else ""
                options = item.get("options", []) if isinstance(item, dict) else []
                choices = '<ol type="a">' + "".join(f"<li>{escape(str(option))}</li>" for option in options) + "</ol>" if options else ""
                parts.append(f"    <li><p>{prompt}</p>{choices}{details}</li>")
            parts.append("  </ol>")
        tasks = data.get("tasks")
        if isinstance(tasks, list) and tasks:
            parts += ["  <h3>Ahora tú – Your turn</h3>", "  <ul>"]
            parts += [f"    <li><strong>{escape(task['label'])}:</strong> {escape(task['text'])}</li>" for task in tasks]
            parts.append("  </ul>")
        parts.append("</section>")

    questions = data.get("questions")
    if isinstance(questions, list) and questions:
        parts += ["", '<section id="questions">', "  <h2>Preguntas – Questions</h2>", '  <ol class="question-list">']
        for question in questions:
            parts.append(f"    <li>{escape(str(question))}</li>")
        parts += ["  </ol>", "</section>"]

    return "\n".join(parts).rstrip() + "\n"
