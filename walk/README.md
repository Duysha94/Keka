# KEKA, The Walk

Concept prototype. The site opens on the full-screen runway film. Scrolling shrinks the film into a
door at the end of a white runway, and the line-up walks out of it: each scroll step (or drag, arrow
key, or a click on a figure) brings the next look to the front and walks the last one past the camera.
The two pieces of the front look sit beside it with save and add-to-bag; "Add the look" adds both.
Below the walk: a manifesto that inks itself in with photographs set into the sentence; "Leave only what matters" (the photograph grows, the words are pushed to the corners and lose weight); a 3D flight through nine lookbooks; four news stories as full-screen cards stacked on black; the store with a line that runs with your scroll; a footer uncovered under the page.

- White ground, black type; colour only from the photographs. Montserrat only, 100 to 900.
- Models and pieces are cut out of KEKA runway photographs (`concepts/media/cut`, `concepts/media/piece`).
- Prices are samples, not stock. The store is "coming soon"; the notify forms send nothing.

Build: `python3 tools/make_data.py && python3 tools/build.py` → `index.html` (open via a local server).
