(function($){
	$(document).on('click', '.fis-select-media', function(e){
		e.preventDefault();
		var $btn = $(this);
		var $picker = $btn.closest('.fis-media-picker');
		var $hidden = $picker.find('input[type="hidden"]');
		var $preview = $picker.find('.fis-media-preview');

		var frame = wp.media({
			title: (window.FIS_ADMIN && FIS_ADMIN.i18n && FIS_ADMIN.i18n.choose_image) || 'Choose Image',
			button: { text: (window.FIS_ADMIN && FIS_ADMIN.i18n && FIS_ADMIN.i18n.use_image) || 'Use this image' },
			multiple: false
		});

		frame.on('select', function(){
			var attachment = frame.state().get('selection').first().toJSON();
			$hidden.val(attachment.id);
			$preview.html('<img src="' + attachment.sizes.thumbnail.url + '" style="max-width:100px;height:auto;" />');
		});

		frame.open();
	});
})(jQuery);
