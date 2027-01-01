<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BookAboutResource extends JsonResource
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
            'description' => $this->description,
            'author' => $this->author,
            'bookimg' =>  $this->bookimg,
            'genre' => optional($this->getGenre)->genre,
            'genreid' => optional($this->getGenre)->id,
            'genrename' => optional($this->getGenre)->genrename,
            'status' => optional($this->grtStatus)->status,
            'statusid' => optional($this->grtStatus)->id,
            'reting' => $this->reting,
            'release' => $this->release,
        ];
    }
}
