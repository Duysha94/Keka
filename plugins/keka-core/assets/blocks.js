/* KEKA blocks in the editor. Every block is a card in the page: its texts, photographs and links are
   edited right in the card when it is selected (and in the sidebar); the site draws it as designed. */
(function (wp) {
  'use strict';
  const el = wp.element.createElement, Fragment = wp.element.Fragment;
  const be = wp.blockEditor, c = wp.components, __ = wp.i18n.__, useSelect = wp.data.useSelect;
  const data = window.kekaBlocks || { blocks: {}, collections: [] };

  function Thumb(props) {
    const media = useSelect(function (select) { return props.id ? select('core').getMedia(props.id) : null; }, [props.id]);
    const src = media && (media.media_details && media.media_details.sizes && media.media_details.sizes.thumbnail ? media.media_details.sizes.thumbnail.source_url : media.source_url);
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

  function control(key, f, attrs, set) {
    const v = attrs[key], on = function (x) { const o = {}; o[key] = x; set(o); };
    const common = { key: key, label: f.label, __nextHasNoMarginBottom: true };
    switch (f.type) {
      case 'textarea': return el(c.TextareaControl, Object.assign({}, common, { value: v || '', rows: 4, onChange: on }));
      case 'number': return el(c.RangeControl, Object.assign({}, common, { value: v, min: 1, max: 24, onChange: on }));
      case 'toggle': return el(c.ToggleControl, Object.assign({}, common, { checked: !!v, onChange: on }));
      case 'collection': return el(c.SelectControl, Object.assign({}, common, { value: v, options: [{ value: 0, label: '—' }].concat(data.collections), onChange: function (x) { on(parseInt(x, 10) || 0); } }));
      case 'image': return el(c.BaseControl, common, el(ImagePick, { value: v, onChange: on }));
      case 'images': return el(c.BaseControl, common, el(ImagePick, { value: v, multiple: true, onChange: on }));
      default: return el(c.TextControl, Object.assign({}, common, { value: v || '', type: f.type === 'url' ? 'url' : 'text', onChange: on }));
    }
  }

  function summary(b, attrs) {
    const line = attrs.title || attrs.name || attrs.overlay || attrs.statement || attrs.words || attrs.label || (attrs.text ? String(attrs.text).slice(0, 120) + '…' : '');
    let ids = [];
    Object.keys(b.fields).forEach(function (k) {
      if (b.fields[k].type === 'image' && attrs[k]) ids.push(attrs[k]);
      if (b.fields[k].type === 'images' && attrs[k]) ids = ids.concat(attrs[k]);
    });
    return el('div', { className: 'keka-sum' },
      line ? el('p', { className: 'keka-sum-t' }, line) : null,
      ids.length ? el('div', { className: 'keka-thumbs' }, ids.slice(0, 6).map(function (id) { return el(Thumb, { key: id, id: id }); })) : null,
      el('p', { className: 'keka-sum-n' }, b.note || ''));
  }

  Object.keys(data.blocks).forEach(function (name) {
    const b = data.blocks[name];
    wp.blocks.registerBlockType('keka/' + name, {
      title: b.title, icon: b.icon, category: 'keka', apiVersion: 3, description: b.note,
      edit: function (props) {
        const attrs = props.attributes, set = props.setAttributes, bp = be.useBlockProps({ className: 'keka-block-card' });
        const fields = Object.keys(b.fields).map(function (k) { return control(k, b.fields[k], attrs, set); });
        return el(Fragment, null,
          el(be.InspectorControls, null, el(c.PanelBody, { title: b.title, initialOpen: true },
            b.note ? el('p', { className: 'components-base-control__help' }, b.note) : null, fields)),
          el('div', bp,
            el('p', { className: 'keka-card-h' }, el(c.Icon, { icon: b.icon, size: 18 }), el('span', null, 'KEKA · ' + b.title)),
            props.isSelected ? el('div', { className: 'keka-card-fields' }, Object.keys(b.fields).map(function (k) { return control(k, b.fields[k], attrs, set); })) : summary(b, attrs)));
      },
      save: function () { return null; }
    });
  });
})(window.wp);
