# PHP ASCII Dungeon

A small ASCII dungeon crawler written in PHP.  
I built this while preparing for a college PHP exam, choosing to learn the language by building something instead of memorizing theory.

The project explores procedural dungeon generation, session-based game state, and simple turn-based mechanics rendered in the browser.

---

## Features

- Procedural dungeon generation (60 × 30 grid)
- Session-based game state using `$_SESSION`
- Turn-based movement system
- Simple combat system with randomized damage
- Item interactions (treasure, health potions, swords)
- Keyboard movement (Arrow keys / WASD)
- ASCII grid rendering styled like a terminal

---

## Controls

Move using:

- **Arrow Keys**
- **W A S D**

Goal: explore the dungeon, collect gold, and reach the **exit (E)**.

---

## Tiles

| Symbol | Meaning |
|------|------|
| `@` | Player |
| `#` | Wall |
| `.` | Floor |
| `M` | Monster |
| `T` | Treasure |
| `H` | Health potion |
| `S` | Sword |
| `E` | Exit |

---

## Technical Notes

- The dungeon is generated using randomized grid logic.
- Player state, map, and turns are stored in **PHP sessions**.
- Movement is handled with **JavaScript key events** that trigger server requests.
- Each dungeon tile is rendered using styled HTML `<span>` elements.

---

## Run locally

```bash
php -S localhost:8000
```
then open in browser [http://localhost:8000](http://localhost:8000)
