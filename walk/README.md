# KEKA, The Walk

Concept prototype. The site opens on the full-screen runway film. Scrolling shrinks the film into a
door at the end of a white runway, and the line-up walks out of it: each scroll step (or drag, arrow
key, or a click on a figure) brings the next look to the front and walks the last one past the camera.
The two pieces of the front look sit beside it with save and add-to-bag; "Add the look" adds both.
Below the walk: About, nine lookbooks (viewer), four news articles (reader), store notify, footer.

- White ground, black type; colour only from the photographs. Anybody (width axis) and Schibsted Grotesk.
- Models and pieces are cut out of KEKA runway photographs (`concepts/media/cut`, `concepts/media/piece`).
- Prices are samples, not stock. The store is "coming soon"; the notify forms send nothing.

Build: `python3 tools/make_data.py && python3 tools/build.py` → `index.html` (open via a local server).
