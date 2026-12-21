<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContentRequest;
use App\Http\Resources\ContentResource;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CreatorContentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ContentResource::collection(
            Content::where('creator_id', $request->user()->id)->get(),
        );
    }

    public function store(StoreContentRequest $request): JsonResponse
    {
        $data = $this->validatedContentData($request);
        $content = Content::create([
            ...$data,
            'creator_id' => $request->user()->id,
        ]);

        return (new ContentResource($content))->response()->setStatusCode(201);
    }

    public function show(Request $request, Content $content): ContentResource
    {
        return new ContentResource($this->ownedContent($request, $content));
    }

    public function update(StoreContentRequest $request, Content $content): ContentResource
    {
        $content = $this->ownedContent($request, $content);
        $previousImageUrl = $content->image_url;
        $content->update($this->validatedContentData($request));
        if ($previousImageUrl !== $content->image_url) {
            $this->deleteUploadedImageIfUnused($previousImageUrl, $request);
        }

        return new ContentResource($content->refresh());
    }

    public function destroy(Request $request, Content $content): Response
    {
        $content = $this->ownedContent($request, $content);
        $imageUrl = $content->image_url;
        $content->delete();
        $this->deleteUploadedImageIfUnused($imageUrl, $request);

        return response()->noContent();
    }

    private function ownedContent(Request $request, Content $content): Content
    {
        return Content::where('creator_id', $request->user()->id)
            ->findOrFail($content->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedContentData(StoreContentRequest $request): array
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $path = $this->storeImage($request->file('image'));
            $data['image_url'] = $request->getSchemeAndHttpHost().'/storage/'.$path;
        }

        unset($data['image']);

        return $data;
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->storePublicly('uploads', 'public');

        if ($path === false) {
            throw new \RuntimeException('Unable to store uploaded content image.');
        }

        return $path;
    }

    private function deleteUploadedImageIfUnused(?string $imageUrl, Request $request): void
    {
        $path = $this->uploadedImagePath($imageUrl, $request);
        if ($path === null || DB::table('contents')->where('image_url', $imageUrl)->exists()) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new \RuntimeException('Unable to delete unused content image.');
        }
    }

    private function uploadedImagePath(?string $imageUrl, Request $request): ?string
    {
        if ($imageUrl === null) {
            return null;
        }

        $parts = parse_url($imageUrl);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'], $parts['path'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'];
        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }
        if (strcasecmp($origin, $request->getSchemeAndHttpHost()) !== 0) {
            return null;
        }

        $path = rawurldecode($parts['path']);
        if (! str_starts_with($path, '/storage/uploads/')) {
            return null;
        }

        $relativePath = substr($path, strlen('/storage/'));
        if (str_contains($relativePath, '..') || str_contains($relativePath, '\\')) {
            return null;
        }

        return $relativePath;
    }
}
