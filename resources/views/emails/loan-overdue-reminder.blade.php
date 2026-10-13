<x-mail::message>
Bonjour,

Nous vous rappelons que le prêt suivant n'a pas encore été rendu à la ludothèque :

<x-mail::panel>
@foreach ($gameTitles as $title)
- {{ $title }}
@endforeach

Date de retour prévue : **{{ \Illuminate\Support\Carbon::parse($limitAt)->translatedFormat('d F Y') }}**
</x-mail::panel>

Merci de nous le rapporter dès que possible, ou de nous contacter si vous rencontrez une difficulté.

Bonne journée,<br>
La ludothèque
</x-mail::message>
