/* KEKA admin: media pickers and the photographs of a collection. */
(function ($) {
  'use strict';
  $(document).on('click', '.keka-media-pick', function () {
    const box = $(this).closest('.keka-media'), type = box.data('type') || 'image';
    const frame = wp.media({ title: box.closest('tr').find('th').text() || 'KEKA', library: { type: type }, multiple: false });
    frame.on('select', function () {
      const a = frame.state().get('selection').first().toJSON();
      box.find('input').val(a.id);
      box.find('.keka-media-preview').html(type === 'image' ? $(new Image()).attr({ src: (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url), alt: '' }) : $('<span>').text(a.title || a.filename));
      box.find('.keka-media-clear').prop('hidden', false);
    });
    frame.open();
  });
  $(document).on('click', '.keka-media-clear', function () {
    const box = $(this).closest('.keka-media');
    box.find('input').val('0'); box.find('.keka-media-preview').empty(); $(this).prop('hidden', true);
  });

  function syncGallery(box) {
    box.find('input[name="keka_gallery"]').val(box.find('li').map(function () { return $(this).data('id'); }).get().join(','));
  }
  $(document).on('click', '.keka-gallery-add', function () {
    const box = $(this).closest('.keka-gallery');
    const frame = wp.media({ title: 'Photographs', library: { type: 'image' }, multiple: 'add' });
    frame.on('select', function () {
      frame.state().get('selection').each(function (m) {
        const a = m.toJSON();
        $('<li>').attr('data-id', a.id).append($(new Image()).attr({ src: (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url), alt: '' }), $('<button type="button" class="keka-gallery-remove" aria-label="Remove">×</button>')).appendTo(box.find('.keka-gallery-list'));
      });
      syncGallery(box);
    });
    frame.open();
  });
  $(document).on('click', '.keka-gallery-remove', function () { const box = $(this).closest('.keka-gallery'); $(this).closest('li').remove(); syncGallery(box); });
  $(function () {
    if ($.fn.sortable) $('.keka-gallery-list').sortable({ update: function () { syncGallery($(this).closest('.keka-gallery')); } });
  });
})(jQuery);
