(function($){
	function buildCanvasContainers($form){
		$form.find('.fis-canvas').each(function(){
			var $canvas = $(this);
			if ($canvas.data('fis-ready')) return;
			$canvas.data('fis-ready', true);

			var bgUrl = $canvas.data('bg') || '';
			var width = parseInt($canvas.data('width'), 10) || 0;
			var height = parseInt($canvas.data('height'), 10) || 0;

			$canvas.empty();
			$canvas.css({ position: 'relative', width: width ? width + 'px' : '100%', height: height ? height + 'px' : 'auto' });
			$canvas.attr('role','img');

			if (bgUrl) {
				var $bg = $('<img/>', { class: 'fis-bg', 'aria-hidden': 'true', alt: '' }).css({ width: '100%', height: 'auto', display: 'block' });
				$bg.attr('src', bgUrl);
				$canvas.append($bg);
			}
		});
	}

	function attachLayers($form){
		$form.find('.fis-layer').each(function(){
			var $layer = $(this);
			if ($layer.data('fis-attached')) return;

			// Find preceding canvas within the same form section hierarchy.
			var $parentCanvas = $layer.prevAll('.fis-canvas').first();
			if ($parentCanvas.length === 0) {
				// Try to find the nearest canvas in the form
				$parentCanvas = $form.find('.fis-canvas').last();
			}
			if ($parentCanvas.length === 0) return;

			$layer.data('fis-attached', true);
			var src = $layer.data('src');
			if (!src) return;

			var $img = $('<img/>', { class: 'fis-layer-img', alt: '' }).css({ position: 'absolute', top: 0, left: 0, width: '100%', height: 'auto', display: 'none' });
			$img.attr('src', src);
			$img.appendTo($parentCanvas);

			$layer.data('fis-img', $img);

			// Observe visibility toggles from Formidable conditional logic by watching the field wrapper
			var $wrapper = $layer.closest('.frm_form_field');
			var targetEl = ($wrapper.length ? $wrapper.get(0) : $layer.get(0));
			var observer = new MutationObserver(function(){
				var visible = ($wrapper.length ? $wrapper.is(':visible') : $layer.is(':visible'));
				$img.css('display', visible ? 'block' : 'none');
			});
			observer.observe(targetEl, { attributes: true, attributeFilter: ['style','class'] });

			// Initialize visibility
			var isVisible = ($wrapper && $wrapper.length) ? $wrapper.is(':visible') : $layer.is(':visible');
			$img.css('display', isVisible ? 'block' : 'none');
		});
	}

	function syncVisibility($form){
		$form.find('.fis-layer').each(function(){
			var $layer = $(this);
			var $img = $layer.data('fis-img');
			if (!$img) return;
			$img.css('display', $layer.is(':visible') ? 'block' : 'none');
		});

		// Optionally, if a canvas itself becomes invisible, hide all its children images
		$form.find('.fis-canvas').each(function(){
			var $canvas = $(this);
			if (!$canvas.is(':visible')) {
				$canvas.find('.fis-layer-img').css('display','none');
			}
		});
	}

	function mergeCanvases($form){
		$form.find('.fis-canvas').each(function(){
			var $canvas = $(this);
			var $bg = $canvas.find('img.fis-bg').first();
			var $layers = $canvas.find('img.fis-layer-img:visible');
			var $hidden = $canvas.nextAll('input.fis-merged').first();
            var shouldUpload = parseInt($canvas.data('upload'), 10) === 1;
            var uploadTitle = ($canvas.data('title') || 'merged-image');

			if ($bg.length === 0) {
				$hidden.val('');
				return; // No background, skip
			}

			var imgW = $bg[0].naturalWidth;
			var imgH = $bg[0].naturalHeight;
			if (!imgW || !imgH) {
				$hidden.val('');
				return;
			}

			var canvas = document.createElement('canvas');
			canvas.width = imgW;
			canvas.height = imgH;
			var ctx = canvas.getContext('2d');

			ctx.drawImage($bg[0], 0, 0, imgW, imgH);
			$layers.each(function(){
				var img = this;
				// Draw each visible layer covering the same canvas size
				ctx.drawImage(img, 0, 0, imgW, imgH);
			});

			try {
				var dataUrl = canvas.toDataURL('image/png');
				$hidden.val(dataUrl);

				if (shouldUpload && window.FIS_DATA && FIS_DATA.ajax_url) {
					$.ajax({
						type: 'POST',
						url: FIS_DATA.ajax_url,
						data: {
							action: 'fis_upload_merged',
							image_base64: dataUrl,
							title: uploadTitle,
							nonce: FIS_DATA.nonce
						}
					}).fail(function(){
						if (window.console) console.warn(FIS_DATA.i18n && FIS_DATA.i18n.upload_failed || 'Upload failed');
					});
				}
			} catch (e) {
				console.error('FIS merge failed', e);
				$hidden.val('');
			}
		});
	}

	function canvasesNeedingUpload($form){
		var list = [];
		$form.find('.fis-canvas').each(function(){
			var $canvas = $(this);
			var shouldUpload = parseInt($canvas.data('upload'), 10) === 1;
			if (shouldUpload) list.push($canvas);
		});
		return list;
	}

	function hookSubmit($form){
		$form.on('submit.fis', function(e){
			// Always merge to populate hidden inputs
			mergeCanvases($form);

			var needing = canvasesNeedingUpload($form);
			if (!needing.length) {
				return true; // allow default submit
			}

			if ($form.data('fis-submitting')) {
				return true; // already processed
			}

			e.preventDefault();

			var uploads = needing.map(function($canvas){
				var $hidden = $canvas.nextAll('input.fis-merged').first();
				var uploadTitle = ($canvas.data('title') || 'merged-image');
				var dataUrl = $hidden.val();
				if (!dataUrl) return $.Deferred().resolve().promise();
				return $.ajax({
					type: 'POST',
					url: (window.FIS_DATA && FIS_DATA.ajax_url) || '/wp-admin/admin-ajax.php',
					data: {
						action: 'fis_upload_merged',
						image_base64: dataUrl,
						title: uploadTitle,
						nonce: (window.FIS_DATA && FIS_DATA.nonce) || ''
					}
				}).then(function(resp){
					if (resp && resp.success && resp.data && resp.data.url) {
						$hidden.val(resp.data.url);
					}
				}).fail(function(){
					if (window.console) console.warn((window.FIS_DATA && FIS_DATA.i18n && FIS_DATA.i18n.upload_failed) || 'Upload failed');
				});
			});

			$.when.apply($, uploads).always(function(){
				$form.data('fis-submitting', true);
				$form.trigger('submit');
			});
		});
	}

	$(document).on('frmPageChanged frmFieldChanged frmAfterAddRow', function(e){
		var $form = $(e.target).closest('form');
		if ($form.length) {
			buildCanvasContainers($form);
			attachLayers($form);
			syncVisibility($form);
		}
	});

	$(function(){
		$('form').each(function(){
			var $form = $(this);
			if (!$form.hasClass('frm-show-form')) return; // only formidable forms
			buildCanvasContainers($form);
			attachLayers($form);
			syncVisibility($form);
			hookSubmit($form);
		});
	});
})(jQuery);
