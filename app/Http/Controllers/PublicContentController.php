<?php

namespace App\Http\Controllers;

use App\Http\Resources\ContentResource;
use App\Models\Content;
use App\Models\Media;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class PublicContentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $search = request('search', request('q'));
        $creatorContents = Content::query()
            ->when($search, fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->get();
        $mediaContents = Media::query()
            ->when($search, fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->with(['penggunas', 'activeLoans'])
            ->get();

        return ContentResource::collection(
            (new Collection($creatorContents))->concat($mediaContents)
                ->sortByDesc('created_at')
                ->values(),
        );
    }
}
