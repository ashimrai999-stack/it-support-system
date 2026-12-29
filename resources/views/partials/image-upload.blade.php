@php
    $imageBag = $errors->getBag($bag ?? 'default');
    $imageError = $imageBag->first('images') ?: $imageBag->first('images.*');
@endphp

<label for="ticketImages" class="form-label">Attach pictures <span class="text-muted">(optional)</span></label>


<input type="file" id="ticketImages" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp"
       @isset($formId) form="{{ $formId }}" @endisset
       class="form-control {{ $imageError ? 'is-invalid' : '' }}">



@if ($imageError) <div class="invalid-feedback">{{ $imageError }}</div> @endif
<div class="form-text">Up to 3 pictures (JPG, PNG or WEBP), 5 MB each.</div>
<div id="ticketImagesWarning" class="text-danger small"></div>
<div id="ticketImagesPreview" class="d-flex flex-wrap gap-2 mt-2"></div>

<script>
(function () {
    var input = document.getElementById('ticketImages');
    var preview = document.getElementById('ticketImagesPreview');
    var warning = document.getElementById('ticketImagesWarning');

    input.addEventListener('change', function () {
        preview.innerHTML = '';
        warning.textContent = '';
        var files = Array.from(input.files);

        if (files.length > 3 || files.some(function (f) { return f.size > 5 * 1024 * 1024; })) {
            warning.textContent = 'Choose up to 3 pictures, each 5 MB or smaller.';
            input.value = '';
            return;
        }

        files.forEach(function (file) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.className = 'rounded border';
            img.style.cssText = 'width:90px;height:90px;object-fit:cover';
            preview.appendChild(img);
        });
    });
})();
</script>