# Workspace Skills

Folder ini digunakan untuk menyimpan **Skills** khusus project ini di Antigravity.
Antigravity akan secara otomatis mendeteksi setiap skill yang ada di dalam sub-folder `.agents/skills/<nama-skill>/SKILL.md`.

## Struktur Direktori Skill

Setiap skill memiliki struktur sebagai berikut:

```text
.agents/skills/<nama-skill>/
├── SKILL.md          # Wajib: Berisi instruksi dan frontmatter YAML (name & description)
├── scripts/          # Opsional: Script bantuan / otomatisasi
├── examples/         # Opsional: Contoh implementasi kode
├── resources/        # Opsional: Template, aset, atau file pendukung
└── references/       # Opsional: Dokumentasi detail (PRD, API spec, dll)
```

## Format SKILL.md

```markdown
---
name: nama-skill
description: Penjelasan kapan dan untuk apa skill ini digunakan oleh agen AI.
---

# Nama Skill

Instruksi langkah demi langkah untuk agen AI.
```

