/* KEKA blocks in the editor: a quiet card in the page, every field in the sidebar.
   The page itself shows the block as the theme draws it. */
(function (wp) {
  'use strict';
  var el = wp.element.createElement, Fragment = wp.element.Fragment;
  var be = wp.blockEditor, c = wp.components, __ = wp.i18n.__;
  var data = window.kekaBlocks || { blocks: {}, collections: [] };

  function ImagePick(props) {
    var multiple = props.multiple, value = props.value;
    var count = multiple ? (value || []).length : (value ? 1 : 0);
    return el(be.MediaUploadCheck, null, el(be.MediaUpload, {
      allowedTypes: ['image'], multiple: multiple, gallery: multiple, value: value,
      onSelect: function (m) { props.onChange(multiple ? m.map(function (x) { return x.id; }) : m.id); },
      render: function (o) {
        return el('div', { className: 'keka-pick' },
          el(c.Button, { variant: 'secondary', onClick: o.open }, count ? __('Change', 'keka-core') + ' (' + count + ')' : __('Choose', 'keka-core')),
          count ? el(c.Button, { variant: 'link', isDestructive: true, onClick: function () { props.onChange(multiple ? [] : 0); } }, __('Remove', 'keka-core')) : null);
      }
    }));
  }

  function control(key, f, attrs, set) {
    var v = attrs[key], on = function (x) { var o = {}; o[key] = x; set(o); };
    switch (f.type) {
      case 'textarea': return el(c.TextareaControl, { key: key, label: f.label, value: v || '', rows: 6, onChange: on });
      case 'number': return el(c.RangeControl, { key: key, label: f.label, value: v, min: 1, max: 24, onChange: on });
      case 'collection': return el(c.SelectControl, { key: key, label: f.label, value: v, options: [{ value: 0, label: '—' }].concat(data.collections), onChange: function (x) { on(parseInt(x, 10) || 0); } });
      case 'image': return el(c.BaseControl, { key: key, label: f.label, __nextHasNoMarginBottom: true }, el(ImagePick, { value: v, onChange: on }));
      case 'images': return el(c.BaseControl, { key: key, label: f.label, __nextHasNoMarginBottom: true }, el(ImagePick, { value: v, multiple: true, onChange: on }));
      default: return el(c.TextControl, { key: key, label: f.label, value: v || '', type: f.type === 'url' ? 'url' : 'text', onChange: on });
    }
  }

  Object.keys(data.blocks).forEach(function (name) {
    var b = data.blocks[name];
    wp.blocks.registerBlockType('keka/' + name, {
      title: b.title, icon: b.icon, category: 'keka', apiVersion: 3,
      edit: function (props) {
        var attrs = props.attributes, set = props.setAttributes, bp = be.useBlockProps({ className: 'keka-block-card' });
        var summary = attrs.title || attrs.overlay || attrs.statement || attrs.words || (attrs.text ? String(attrs.text).slice(0, 80) + '…' : '');
        return el(Fragment, null,
          el(be.InspectorControls, null, el(c.PanelBody, { title: b.title, initialOpen: true },
            b.note ? el('p', { className: 'components-base-control__help' }, b.note) : null,
            Object.keys(b.fields).map(function (k) { return control(k, b.fields[k], attrs, set); }))),
          el('div', bp, el(c.Placeholder, { icon: b.icon, label: 'KEKA · ' + b.title, instructions: summary || b.note })));
      },
      save: function () { return null; }
    });
  });
})(window.wp);
