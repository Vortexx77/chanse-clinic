@props(['visit'])
<a class="btn btn-white" href="tel:{{ $visit->phone }}" data-key="dial-{{ $visit->id }}"><x-icon name="phone"/>Call</a><a class="btn btn-quiet" href="{{ $visit->whatsappUrl() }}" target="_blank" rel="noopener" data-key="chat-{{ $visit->id }}"><x-icon name="message-circle"/>WhatsApp</a>
