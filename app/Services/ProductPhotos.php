<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductPhotos
{
    public function save(?UploadedFile $file): ?string
    {
        if (!$file) return null;
        $image=@imagecreatefromstring($file->get());
        if (!$image) throw ValidationException::withMessages(['photo'=>'Choose a PNG or JPEG photo.']);
        $name=Str::uuid().'.jpg'; ob_start();
        try { imagejpeg($image,null,90); $bytes=ob_get_contents(); }
        finally { ob_end_clean(); imagedestroy($image); }
        if (!Storage::disk('local')->put('product-photos/'.$name,$bytes)) throw ValidationException::withMessages(['photo'=>'Could not save this photo.']);
        return $name;
    }
    public function discard(?string $name): void { if ($name) Storage::disk('local')->delete('product-photos/'.$name); }
    public function response(string $name)
    {
        abort_unless(preg_match('/^[a-f0-9-]{36}\.jpg$/',$name),404);
        $disk=Storage::disk('local'); abort_unless($disk->exists('product-photos/'.$name),404);
        return response()->file($disk->path('product-photos/'.$name),['Content-Type'=>'image/jpeg','X-Content-Type-Options'=>'nosniff']);
    }
}
