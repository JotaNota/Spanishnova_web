"""Convert the repository's Markdown lesson templates to WordPress fragments."""
import re
import unicodedata
from html import escape
from pathlib import Path

from .paths import GENERATED_MARKDOWN, GENERATED_HTML

TYPES = ("grammar", "vocabulary", "readings", "conversations")
HEAD = re.compile(r"^(#{1,6})\s+(.+)$")
ITEM = re.compile(r"^(\s*)(?:(\d+)[.)]|[-*+])\s+(.+)$")
ANSWER = re.compile(r"^(?:Respuesta|Answer):\s*", re.I)
PAIR = re.compile(r"\s+(?:->|→|–|—)\s+")
ALIASES = {
    "useful-vocabulary": "vocabulario", "vocabulary": "vocabulario",
    "common-phrases": "frases-comunes", "fun-phrase": "frase-divertida",
    "exercises": "ejercicios", "questions": "preguntas",
    "conversation": "conversacion", "roleplay": "situacion",
    "discussion": "para-conversar", "useful-phrases": "frases-utiles",
    "practice": "practica", "translate": "traducir",
}
EXERCISE_SECTIONS = {"ejercicios", "actividad", "practica"}
ANSWER_GROUPS = {"traducir", "traduce", "traduccion", "completar", "complete",
                 "seleccion-simple", "multiple-choice", "verdadero-o-falso"}
GRAMMAR_IDS = {"como-cuando-lo-usamos": "usos", "oraciones": "oraciones"}


def slugify(value):
    value = unicodedata.normalize("NFKD", value).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", value.lower()).strip("-")


def key(value):
    value = slugify(value)
    return ALIASES.get(value, value)


def inline(value):
    value = escape(value, quote=False)
    value = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", value)
    value = re.sub(r"(?<!\*)\*([^*]+)\*(?!\*)", r"<em>\1</em>", value)
    return re.sub(r"\x60([^\x60]+)\x60", r"<code>\1</code>", value)


def pair(value, grammar=False):
    fields = PAIR.split(value, maxsplit=1)
    if len(fields) != 2:
        return inline(value)
    left, right = fields
    left = left.removeprefix("**").removesuffix("**")
    return (f"<strong>{inline(left)}</strong> &#8594; <em>{inline(right)}</em>"
            if grammar else f"<strong>{inline(left)}</strong> – {inline(right)}")


def table_cells(line):
    return [cell.strip() for cell in line.strip().strip("|").split("|")]


def render_table(rows, kind, section):
    headers = table_cells(rows[0])
    if len(rows) < 3 or not all(re.fullmatch(r":?-{3,}:?", x) for x in table_cells(rows[1])):
        raise ValueError("Invalid Markdown table")
    data = [table_cells(row) for row in rows[2:]]
    if any(len(row) != len(headers) for row in data):
        raise ValueError("Table has inconsistent column counts")
    if kind in {"readings", "conversations"} and section == "vocabulario":
        if len(headers) != 2:
            raise ValueError("Vocabulary table must have two columns")
        cls = "sn-reading-list" if kind == "readings" else "sn-conversation-vocab-list"
        return f'<ul class="{cls}">' + "".join(
            f"<li><strong>{inline(a)}</strong> – {inline(b)}</li>" for a, b in data
        ) + "</ul>"
    cls = ' class="compact-table"' if kind == "grammar" else ""
    head = "".join(f"<th>{inline(x)}</th>" for x in headers)
    translation = kind == "grammar" and key(headers[-1]) in {"translation", "traduccion", "english", "ingles"}
    body = []
    for row in data:
        cells = []
        for i, cell in enumerate(row):
            attr = ' class="translation"' if translation and i == len(row)-1 else ""
            cells.append(f"<td{attr}>{inline(cell)}</td>")
        body.append("<tr>" + "".join(cells) + "</tr>")
    return f"<table{cls}><thead><tr>{head}</tr></thead><tbody>{''.join(body)}</tbody></table>"


def list_class(kind, section, group, ordered):
    if kind == "grammar":
        if section in EXERCISE_SECTIONS:
            return "exercise-list"
        if section == "formas" and group != "notas":
            return "forms-list"
        return "question-list" if ordered or group == "forma-de-pregunta" else "sentence-list"
    if kind == "readings":
        return "sn-reading-list"
    if kind == "conversations":
        return "sn-conversation-vocab-list" if section == "vocabulario" else "sn-conversation-list"
    return ""


def render_list(items, kind, section, group, ordered):
    cls = list_class(kind, section, group, ordered)
    attr = f' class="{cls}"' if cls else ""
    tag = "ol" if ordered else "ul"
    out = []
    for prompt, extra in items:
        if ordered and section in EXERCISE_SECTIONS and (group in ANSWER_GROUPS or any(ANSWER.match(x) for x in extra)):
            options = [re.sub(r"^[-*+]\s+[a-z][.)]\s*", "", x, flags=re.I)
                       for x in extra if re.match(r"^[-*+]\s+[a-z][.)]\s+", x, re.I)]
            answers = [ANSWER.sub("", x) for x in extra if not re.match(r"^[-*+]\s+[a-z][.)]\s+", x, re.I)]
            if not answers:
                raise ValueError(f"Exercise missing answer: {prompt}")
            prompt = re.sub(r"^Prompt:\s*", "", prompt, flags=re.I)
            answer = inline(" ".join(answers))
            if kind == "grammar":
                choices = '<ol type="a">' + "".join(f"<li>{inline(x)}</li>" for x in options) + "</ol>" if options else ""
                out.append(f"<li><p>{inline(prompt)}</p>{choices}<details><summary>Respuesta</summary><p>{answer}</p></details></li>")
            else:
                choices = '<ol type="a">' + "".join(f"<li>{inline(x)}</li>" for x in options) + "</ol>" if options else ""
                out.append(f"<li>{choices}<details><summary>{inline(prompt)}</summary><p>→ {answer}</p></details></li>")
        elif kind == "conversations" and re.match(r"^Spanish:\s*", prompt, re.I):
            spanish = re.sub(r"^Spanish:\s*", "", prompt, flags=re.I)
            english = " ".join(re.sub(r"^English:\s*", "", x, flags=re.I) for x in extra)
            if not english:
                raise ValueError(f"Missing English phrase: {prompt}")
            out.append(f"<li><strong>{inline(spanish)}</strong> <span>{inline(english)}</span></li>")
        else:
            text = pair(prompt, kind == "grammar")
            if extra:
                text += " " + inline(" ".join(extra))
            out.append(f"<li>{text}</li>")
    return f"<{tag}{attr}>" + "".join(out) + f"</{tag}>"


def blocks(lines, kind, section, group=""):
    out = []
    i = 0
    while i < len(lines):
        line = lines[i]
        if not line.strip():
            i += 1
            continue
        if line.strip() == "\x60sn-conjugation-practice\x60" and kind == "grammar":
            out.append('<p class="sn-conjugation-practice">sn-conjugation-practice</p>')
            i += 1
            continue
        if line.strip().startswith(("~~~", "\x60\x60\x60", "<")):
            raise ValueError(f"Unsupported Markdown block: {line[:80]}")
        if re.fullmatch(r"\s*(?:-{3,}|\*{3,})\s*", line):
            out.append("<hr>")
            i += 1
            continue
        if line.startswith("|"):
            start = i
            while i < len(lines) and lines[i].startswith("|"):
                i += 1
            out.append(render_table(lines[start:i], kind, section))
            continue
        match = ITEM.match(line)
        if match and not match[1]:
            ordered = bool(match[2])
            items = []
            while i < len(lines):
                match = ITEM.match(lines[i])
                if not match or match[1] or bool(match[2]) != ordered:
                    break
                prompt = match[3]
                i += 1
                extra = []
                while i < len(lines):
                    if not lines[i].strip():
                        i += 1
                    elif lines[i].startswith((" ", "\t")):
                        extra.append(lines[i].strip())
                        i += 1
                    else:
                        break
                items.append((prompt, extra))
            if section in {"escenas", "scenes", "conversacion"} and not ordered:
                for prompt, extra in items:
                    speaker, sep, speech = prompt.partition(": ")
                    out.append(f"<p><strong>{inline(speaker)}:</strong> {inline(speech)}</p>" if sep else f"<p>{inline(prompt)}</p>")
                    if extra:
                        out.append(f"<p>{inline(' '.join(extra))}</p>")
            else:
                out.append(render_list(items, kind, section, group, ordered))
            continue
        if line.startswith((" ", "\t")):
            raise ValueError(f"Unexpected indented text: {line[:80]}")
        paragraph = [line]
        i += 1
        while i < len(lines) and lines[i].strip() and not ITEM.match(lines[i]) and not lines[i].startswith("|"):
            paragraph.append(lines[i])
            i += 1
        value = " ".join(paragraph)
        if section in {"frase-divertida", "frases-comunes"}:
            value = pair(value, kind == "grammar")
        else:
            value = inline(value)
        out.append(f"<p>{value}</p>")
    return "\n".join(out)


def groups(lines):
    result = [("", [])]
    for line in lines:
        match = HEAD.match(line)
        if match and len(match[1]) == 3:
            result.append((match[2], []))
        else:
            result[-1][1].append(line)
    return result


def render_markdown_fragment(source, kind):
    if kind not in TYPES:
        raise ValueError(f"Unsupported content type: {kind}")
    lines = source.splitlines()
    while lines and not lines[0].strip():
        lines.pop(0)
    if lines and re.match(r"^#\s+", lines[0]):
        lines.pop(0)
    sections = [("", [])]
    for line in lines:
        match = HEAD.match(line)
        if match and len(match[1]) == 2:
            sections.append((match[2], []))
        elif match and len(match[1]) != 3:
            raise ValueError(f"Unsupported heading: {line}")
        else:
            sections[-1][1].append(line)
    intro = " ".join(x.strip() for x in sections[0][1] if x.strip())
    if not intro or len(sections) < 2:
        raise ValueError("Lesson must include an introduction and at least one H2 section")
    if re.search(r"\ufffd|\{\{|\bTBD\b", source):
        raise ValueError("Unresolved placeholder or broken character in Markdown")
    intro_cls = "intro" if kind == "grammar" else "sn-intro"
    out = [f'<p class="{intro_cls}">{inline(intro)}</p>']
    used = set()
    cls = {"grammar": "", "vocabulary": "sn-vocab-section", "readings": "sn-reading-section",
           "conversations": "sn-conversation-section"}[kind]

    def section_html(title, ident, body):
        if not ident or ident in used:
            raise ValueError(f"Duplicate or empty section ID: {ident}")
        used.add(ident)
        attr = f' class="{cls}"' if cls else ""
        return f'<section{attr} id="{ident}">\n<h2>{inline(title)}</h2>\n{body}\n</section>'

    for title, body in sections[1:]:
        ident = key(title)
        if kind == "grammar":
            ident = GRAMMAR_IDS.get(ident, ident)
        if kind == "conversations" and ident == "frases-comunes":
            ident = "frases-utiles"
        subs = groups(body)
        if kind != "grammar" and kind != "conversations":
            out.append("<hr>")
        if kind == "vocabulary" and ident == "vocabulario" and len(subs) > 1:
            for heading, content in subs:
                rendered = blocks(content, kind, ident, key(heading))
                if heading:
                    if not rendered:
                        raise ValueError(f"Empty vocabulary category: {heading}")
                    out.append(section_html(heading, slugify(heading), rendered))
                elif rendered:
                    out.append(rendered)
            continue
        rendered = []
        for heading, content in subs:
            group = key(heading)
            fragment = blocks(content, kind, ident, group)
            if not heading:
                if fragment:
                    rendered.append(fragment)
                continue
            if not fragment:
                raise ValueError(f"Empty subsection: {heading}")
            if kind == "readings" and ident == "lectura":
                rendered.append(f'<section class="sn-reading-block"><h3>{inline(heading)}</h3><div class="sn-reading-copy">{fragment}</div></section>')
            elif kind == "grammar" and ident == "ejercicios":
                rendered.append(f'<div class="exercise-block"><h3 class="exercise-title">{inline(heading)}</h3>{fragment}</div>')
            else:
                rendered.append(f"<h3>{inline(heading)}</h3>{fragment}")
        content = "\n".join(rendered)
        if not content:
            raise ValueError(f"Empty section: {title}")
        if kind == "conversations":
            wrapper = "sn-conversation-dialogue" if ident == "conversacion" else "sn-conversation-block"
            content = f'<div class="{wrapper}">{content}</div>'
        out.append(section_html(title, ident, content))
    return "\n\n".join(out) + "\n"


def output_path(kind, slug, root=GENERATED_HTML):
    directory = root / kind
    existing = sorted(directory.rglob(f"{slug}.html"))
    if len(existing) > 1:
        raise ValueError(f"Multiple HTML files for {kind}/{slug}")
    if existing:
        return existing[0]
    if kind == "grammar":
        from .roadmap import find_roadmap_row
        row = find_roadmap_row(kind, slug)
        folder = {"verb-usage": "verbs", "tense": "tenses", "particle-set": "particles"}.get(row.get("lesson_type", "").strip())
        if folder:
            directory /= folder
    return directory / f"{slug}.html"


def convert_file(source, kind, overwrite=False, dry_run=False, root=GENERATED_HTML):
    slug = source.stem
    if not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", slug):
        raise ValueError(f"Invalid slug: {slug}")
    target = output_path(kind, slug, root)
    if target.exists() and not overwrite:
        return target, "skipped (existing HTML; use --overwrite)"
    rendered = render_markdown_fragment(source.read_text(encoding="utf-8-sig"), kind)
    if target.exists() and target.read_text(encoding="utf-8") == rendered:
        return target, "unchanged"
    if not dry_run:
        target.parent.mkdir(parents=True, exist_ok=True)
        temporary = target.with_suffix(".html.tmp")
        temporary.write_text(rendered, encoding="utf-8")
        temporary.replace(target)
    return target, "would render" if dry_run else "rendered"
