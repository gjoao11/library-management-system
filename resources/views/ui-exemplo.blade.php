<x-layouts.app>
    <div class="p-8 space-y-4">
        <button type="button" class="btn btn-primary">Botão teste</button>

        <div x-data="{ n: 0 }">
            <button type="button" class="btn" @click="n++">
                Cliques: <span x-text="n"></span>
            </button>
        </div>

        <x-lucide-book-open class="size-6" />
    </div>
</x-layouts.app>
