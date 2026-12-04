@extends('layouts.app')

@section('title', $page->title)

@section('content')
<div class="container py-5">
    <div class="cms-content">
        {!! $page->description !!}
    </div>
</div>
<style>

/* Lists (THIS IS THE BIG ONE) */
.cms-content ul,
.cms-content ol {
  padding-left: 24px;
  margin-bottom: 24px;
}

.cms-content ul li {
  list-style: disc;
  margin-bottom: 10px;
}

.cms-content ol li {
  list-style: decimal;
  margin-bottom: 10px;
}

.cms-content a:hover {
  color: #1d4ed8;
}

/* Images */
.cms-content img {
  max-width: 100%;
  height: auto;
  display: block;
  margin: 24px 0;
  border-radius: 6px;
}

/* Tables */
.cms-content table {
  width: 100%;
  border-collapse: collapse;
  margin: 32px 0;
}
.cms-content th,
.cms-content td {
  border: 1px solid #e5e7eb;
  padding: 12px;
  text-align: left;
}
.cms-content th {
  background: #f9fafb;
  font-weight: 600;
}

/* Blockquotes / Callouts */
.cms-content blockquote {
  margin: 32px 0;
  padding: 16px 20px;
  background: #f1f5ff;
  border-left: 4px solid #2563eb;
}

</style>
@endsection
