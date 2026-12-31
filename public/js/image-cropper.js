/*
 | Optional 200 x 200 cropping for image uploads. Add 'data-crop' to a file input to use it.
 |
 | Once a picture is chosen, a button under the input opens the cropper. The result replaces the chosen file, so the form
 | is sent like any other. If the form has a separate thumbnail (an input named image_th), cropping the main image fills
 | in the thumbnail instead and leaves the main image as it is.
 */
$(document).ready(function() {
    var SIZE = 200;
    var TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    var $modal = null;
    var current = null;

    // Older browsers can't swap the chosen file, so they keep plain uploads
    try {
        new DataTransfer().items.add(new File([''], 'test.png'));
    } catch (error) {
        return;
    }

    $(document).on('change', 'input[type=file][data-crop]', function() {
        // Set when the cropper itself changes the file
        if (this.isCropping) return;
        this.cropSource = this.files[0] || null;
        this.cropPoints = null;
        this.cropIsMade = false;
        showRow(this);
    });

    // The input that gets the cropped picture: the form's thumbnail for a main image, or the input itself
    function targetOf(input) {
        var thumbnail = input.name === 'image' && input.form ? input.form.querySelector('input[name=image_th][data-crop]') : null;
        return thumbnail || input;
    }

    // The preview and buttons under an input
    function showRow(input) {
        if (input.cropRow) {
            URL.revokeObjectURL(input.cropUrl);
            input.cropRow.remove();
            input.cropRow = null;
        }
        var file = input.files[0];
        if (!file || TYPES.indexOf(file.type) < 0) return;

        var target = targetOf(input);
        var isCropped = Boolean(input.cropPoints);
        input.cropUrl = URL.createObjectURL(file);
        input.cropRow = $('<div class="crop-row">').append(
            $('<img alt="">').attr('src', input.cropUrl),
            $('<button type="button" class="btn btn-sm btn-outline-primary">').append(
                $('<i class="fas fa-crop-simple" aria-hidden="true">'),
                document.createTextNode(target !== input ? ' Make a 200 × 200 Thumbnail' : isCropped ? ' Crop Again' : ' Crop to 200 × 200')
            ).on('click', function() {
                openCropper(input.cropSource, target, target === input ? input.cropPoints : null, target !== input || input.cropIsMade);
            })
        );
        if (isCropped) {
            input.cropRow.append($('<button type="button" class="btn btn-sm btn-link">').text(input.cropIsMade ? 'Remove' : 'Use Original').on('click', function() {
                var original = input.cropIsMade ? null : input.cropSource;
                input.cropPoints = null;
                if (!original) input.cropSource = null;
                setFile(input, original);
            }));
        }
        var $wrapper = $(input).closest('.custom-file');
        if ($wrapper.parent().is('.d-flex')) $wrapper = $wrapper.parent();
        input.cropRow.insertAfter($wrapper.length ? $wrapper : $(input));
    }

    // Changes an input's chosen file, and lets the rest of the page know
    function setFile(input, file) {
        var transfer = new DataTransfer();
        if (file) transfer.items.add(file);
        input.isCropping = true;
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.isCropping = false;
        showRow(input);
    }

    function buildModal() {
        $modal = $(
            '<div class="modal fade crop-modal" tabindex="-1" role="dialog" aria-labelledby="cropTitle">' +
                '<div class="modal-dialog" role="document"><div class="modal-content">' +
                    '<div class="modal-header"><span class="modal-title h5 mb-0" id="cropTitle">Crop to 200 × 200</span><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>' +
                    '<div class="modal-body">' +
                        '<p class="mb-2">Drag the picture to move it, and use the slider to zoom.</p>' +
                        '<div class="crop-area"></div>' +
                        '<p class="small mb-2 crop-gif">An animated GIF becomes a still picture.</p>' +
                        '<div class="crop-buttons">' +
                            '<button type="button" class="btn btn-sm btn-outline-primary" data-fit="cover">Fill the Square</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-primary" data-fit="contain">Show It All</button>' +
                            '<button type="button" class="btn btn-primary ml-auto crop-save">Use This</button>' +
                        '</div>' +
                    '</div>' +
                '</div></div>' +
            '</div>'
        ).appendTo('body');

        // The cropper measures itself, so it's only made once the box is visible
        $modal.on('shown.bs.modal', function() {
            current.croppie = new Croppie($modal.find('.crop-area').empty()[0], {
                viewport: { width: SIZE, height: SIZE },
                boundary: { width: '100%', height: 280 },
                // Lets the picture be smaller than the square. The space around it stays see-through
                enforceBoundary: false,
                minZoom: current.contain / 2,
                maxZoom: Math.max(current.cover * 5, 1),
                update: function(position) {
                    if (current) current.last = position.points;
                }
            });
            place(current.points ? { points: current.points } : { zoom: current.cover });
        });
        $modal.on('hidden.bs.modal', function() {
            if (current.croppie) current.croppie.destroy();
            URL.revokeObjectURL(current.url);
            current = null;
            // Bootstrap unlocks the page's scrolling, but the box this was opened from may still be open
            if ($('.modal.show').length) $('body').addClass('modal-open');
        });
        $modal.on('click', '[data-fit]', function() {
            place({ zoom: current[$(this).data('fit')] });
        });
        $modal.on('click', '.crop-save', save);
        // Such as when a phone is turned. The square moves with the box, so the picture has to follow it
        $(window).on('resize', function() {
            if (current && current.croppie && current.last) place({ points: current.last });
        });
    }

    function place(options) {
        return current.croppie.bind($.extend({ url: current.url }, options));
    }

    // isMade is for a thumbnail made from another input's picture, which has no original of its own to go back to
    function openCropper(file, target, points, isMade) {
        if (current) return;
        if (!$modal) buildModal();
        var image = new Image();
        current = { file: file, target: target, image: image, url: URL.createObjectURL(file), points: points, isMade: isMade };
        image.onload = function() {
            current.cover = SIZE / Math.min(image.naturalWidth, image.naturalHeight);
            current.contain = SIZE / Math.max(image.naturalWidth, image.naturalHeight);
            $modal.find('.crop-gif').toggleClass('d-none', file.type !== 'image/gif');
            $modal.modal('show');
        };
        image.onerror = function() {
            URL.revokeObjectURL(current.url);
            current = null;
            alert('That picture can\'t be opened. It may be damaged.');
        };
        image.src = current.url;
    }

    // Draws the part inside the square at 200 x 200, and gives it to the input
    function save() {
        if (!current || !current.croppie) return;
        var job = current;
        var points = job.croppie.get().points.map(Number);
        var scale = SIZE / (points[2] - points[0]);
        var canvas = document.createElement('canvas');
        canvas.width = canvas.height = SIZE;
        var context = canvas.getContext('2d');
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(job.image, -points[0] * scale, -points[1] * scale, job.image.naturalWidth * scale, job.image.naturalHeight * scale);
        canvas.toBlob(function(blob) {
            var target = job.target;
            target.cropIsMade = job.isMade;
            target.cropSource = job.file;
            target.cropPoints = points;
            setFile(target, new File([blob], job.file.name.replace(/\.[^.]*$/, '') + '-200.png', { type: 'image/png' }));
            $modal.modal('hide');
        }, 'image/png');
    }
});
