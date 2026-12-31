/* KEKA blocks in the editor. Every block stands in the page as it does on the site; its texts, photographs and links
   are edited in the sidebar, each item of a list in fields of its own. */
(function (wp) {
  'use strict';
  const el = wp.element.createElement, Fragment = wp.element.Fragment, useState = wp.element.useState, useEffect = wp.element.useEffect, useRef = wp.element.useRef;
  const be = wp.blockEditor, c = wp.components, __ = wp.i18n.__, useSelect = wp.data.useSelect, Drawn = wp.serverSideRender;
  const data = window.kekaBlocks || { blocks: {}, collections: [] };

  function Thumb(props) {
    const media = useSelect(function (select) { return props.id ? select('core').getMedia(props.id) : null; }, [props.id]);
    const src = media && (media.media_details && media.media_details.sizes && media.media_details.sizes.medium ? media.media_details.sizes.medium.source_url : media.source_url);
    return el('span', { className: 'keka-thumb' }, src ? el('img', { src: src, alt: '' }) : null);
  }

  function ImagePick(props) {
    const multiple = props.multiple, value = props.value;
    const ids = multiple ? (value || []) : (value ? [value] : []);
    return el(be.MediaUploadCheck, null, el(be.MediaUpload, {
      allowedTypes: ['image'], multiple: multiple, gallery: multiple, value: value,
      onSelect: function (m) { props.onChange(multiple ? m.map(function (x) { return x.id; }) : m.id); },
      render: function (o) {
        return el('div', { className: 'keka-pick' },
          ids.length ? el('div', { className: 'keka-thumbs' }, ids.map(function (id) { return el(Thumb, { key: id, id: id }); })) : null,
          el(c.Button, { variant: 'secondary', onClick: o.open }, ids.length ? __('Replace', 'keka-core') : __('Choose', 'keka-core')),
          ids.length ? el(c.Button, { variant: 'link', isDestructive: true, onClick: function () { props.onChange(multiple ? [] : 0); } }, __('Remove', 'keka-core')) : null);
      }
    }));
  }

  // A list is stored as text, one item per line, its parts separated by "|": the site reads it as before.
  const toRows = function (text) { return String(text || '').split(/\r?\n/).filter(function (l) { return l.trim() !== ''; }).map(function (l) { return l.split('|').map(function (p) { return p.trim(); }); }); };
  const toText = function (rows) {
    return rows.map(function (r) {
      const parts = r.map(function (p) { return String(p || '').replace(/[|\s]+/g, ' ').trim(); });
      while (parts.length && parts[parts.length - 1] === '') parts.pop();
      return parts.join(' | ');
    }).filter(Boolean).join('\n');
  };

  function Rows(props) {
    const cols = props.columns, state = useState(function () { return toRows(props.value); }), rows = state[0], box = useRef(null), added = useRef(false);
    // Undo, or a change made elsewhere: the fields follow the stored text.
    useEffect(function () { if (toText(rows) !== toText(toRows(props.value))) state[1](toRows(props.value)); }, [props.value]);
    useEffect(function () {
      if (!added.current || !box.current) return;
      added.current = false;
      const all = box.current.querySelectorAll('.keka-item'), last = all[all.length - 1], field = last && last.querySelector('input, textarea');
      if (field) field.focus();
    }, [rows.length]);
    const save = function (next) { state[1](next); props.onChange(toText(next)); };
    const move = function (i, to) { const next = rows.slice(), one = next.splice(i, 1)[0]; next.splice(to, 0, one); save(next); };
    return el('div', { className: 'keka-items', ref: box, role: 'group', 'aria-label': props.label },
      el('p', { className: 'keka-items-h' }, props.label),
      rows.map(function (row, i) {
        return el('div', { key: i, className: 'keka-item' },
          el('div', { className: 'keka-item-h' },
            el('span', null, i + 1),
            el(c.Button, { size: 'small', icon: 'arrow-up-alt2', label: __('Move up', 'keka-core'), disabled: i === 0, onClick: function () { move(i, i - 1); } }),
            el(c.Button, { size: 'small', icon: 'arrow-down-alt2', label: __('Move down', 'keka-core'), disabled: i === rows.length - 1, onClick: function () { move(i, i + 1); } }),
            el(c.Button, { size: 'small', icon: 'trash', label: __('Remove', 'keka-core'), onClick: function () { save(rows.filter(function (r, k) { return k !== i; })); } })),
          cols.map(function (label, k) {
            const long = label.charAt(0) === '*';
            return el(long ? c.TextareaControl : c.TextControl, Object.assign({
              key: k, label: long ? label.slice(1) : label, value: row[k] || '', __nextHasNoMarginBottom: true,
              onChange: function (v) { const next = rows.slice(), one = cols.map(function (x, n) { return row[n] || ''; }); one[k] = v; next[i] = one; save(next); }
            }, long ? { rows: 3 } : { __next40pxDefaultSize: true }));
          }));
      }),
      el(c.Button, { variant: 'secondary', onClick: function () { added.current = true; state[1](rows.concat([cols.map(function () { return ''; })])); } }, __('Add', 'keka-core')));
  }

  function control(key, f, attrs, set) {
    const v = attrs[key], on = function (x) { const o = {}; o[key] = x; set(o); };
    const common = { key: key, label: f.label, __nextHasNoMarginBottom: true }, tall = { __next40pxDefaultSize: true };
    switch (f.type) {
      case 'rows': return el(Rows, { key: key, label: f.label, columns: f.columns, value: v, onChange: on });
      case 'textarea': return el(c.TextareaControl, Object.assign({}, common, { value: v || '', rows: 4, onChange: on }));
      case 'number': return el(c.RangeControl, Object.assign({}, common, tall, { value: v, min: 1, max: 24, onChange: on }));
      case 'toggle': return el(c.ToggleControl, Object.assign({}, common, { checked: !!v, onChange: on }));
      case 'collection': return el(c.SelectControl, Object.assign({}, common, tall, { value: v, options: [{ value: 0, label: '—' }].concat(data.collections), onChange: function (x) { on(parseInt(x, 10) || 0); } }));
      case 'image': return el(c.BaseControl, common, el(ImagePick, { value: v, onChange: on }));
      case 'images': return el(c.BaseControl, common, el(ImagePick, { value: v, multiple: true, onChange: on }));
      default: return el(c.TextControl, Object.assign({}, common, tall, { value: v || '', type: f.type === 'url' ? 'url' : 'text', onChange: on }));
    }
  }

  Object.keys(data.blocks).forEach(function (name) {
    const b = data.blocks[name];
    // Nothing to show yet (no photograph chosen, no text written): the block says what it is.
    const Empty = function () { return el('div', { className: 'keka-block-empty' }, el(c.Icon, { icon: b.icon, size: 20 }), el('p', null, el('b', null, b.title), b.note ? el('span', null, b.note) : null)); };
    wp.blocks.registerBlockType('keka/' + name, {
      title: b.title, icon: b.icon, category: 'keka', apiVersion: 3, description: b.note,
      edit: function (props) {
        const attrs = props.attributes, set = props.setAttributes, bp = be.useBlockProps({ className: 'keka-block' });
        const post = useSelect(function (select) { const e = select('core/editor'); return e && e.getCurrentPostId ? e.getCurrentPostId() : 0; }, []);
        return el(Fragment, null,
          el(be.InspectorControls, null, el(c.PanelBody, { title: b.title, initialOpen: true, className: 'keka-fields' },
            Object.keys(b.fields).map(function (k) { return control(k, b.fields[k], attrs, set); }))),
          el('div', bp, el(c.Disabled, null, el(Drawn, { block: 'keka/' + name, attributes: attrs, httpMethod: 'POST', urlQueryArgs: typeof post === 'number' && post ? { post_id: post } : {}, EmptyResponsePlaceholder: Empty }))));
      },
      save: function () { return null; }
    });
  });
})(window.wp);
