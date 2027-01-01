<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BookPreviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request $this
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'bookimg' => $this->bookimg,
            'genre' => optional($this->getGenre)->genre,
            'genrename' => optional($this->getGenre)->genrename,
            'status' => optional($this->grtStatus)->status,
            'reting' => $this->reting,
        ];
    }
}
