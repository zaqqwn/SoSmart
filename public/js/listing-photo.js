/*
 | SoSmart - listing-photo.js
 | New and Edit listing: show the chosen photo in the frame straight away,
 | before the form is sent, so the seller sees what buyers will see.
 |
 | URL.createObjectURL gives the browser a temporary address for the local
 | file; nothing is uploaded until the form is submitted. Without JavaScript
 | the file input still works, there is just no preview.
 */
document.addEventListener('DOMContentLoaded', function () {
    var input = document.querySelector('[data-photo-input]');
    var frame = document.querySelector('[data-photo-frame]');

    if (!input || !frame) {
        return;
    }

    var preview = frame.querySelector('[data-photo-preview]');
    var empty = frame.querySelector('[data-photo-empty]');
    var original = preview.getAttribute('src');
    var objectUrl = null;

    input.addEventListener('change', function () {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        var file = input.files && input.files[0];

        if (file && /^image\//.test(file.type)) {
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
        } else if (original) {
            // Choice cleared: back to the photo the listing already has.
            preview.src = original;
        } else {
            preview.hidden = true;
            empty.hidden = false;
            frame.classList.remove('has-photo');
            return;
        }

        preview.hidden = false;
        empty.hidden = true;
        frame.classList.add('has-photo');
    });
});
