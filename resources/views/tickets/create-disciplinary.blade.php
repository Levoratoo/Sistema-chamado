@extends('layouts.app')

@section('content')
<div class="py-12">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4">
                <div class="flex-1">
                    <h1 class="text-3xl font-bold text-gray-900">{{ $requestType->name }}</h1>
                    <p class="mt-2 text-gray-600">{{ $requestType->description }}</p>
                </div>
                <div class="flex-shrink-0">
                    <a href="{{ route('request-areas.show', 'gente-gestao') }}" class="inline-flex items-center bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        Voltar aos Tipos
                    </a>
                </div>
            </div>
        </div>

        <!-- Formulário -->
        <div class="bg-white shadow-sm sm:rounded-lg">
            <form method="POST" action="{{ route('tickets.store-disciplinary') }}" enctype="multipart/form-data" class="p-6 space-y-6">
                @csrf

                <!-- Justificativa -->
                <div>
                    <label for="justificativa" class="block text-sm font-medium text-gray-700 mb-2">
                        Justificativa <span class="text-red-500">*</span>
                    </label>
                    <textarea id="justificativa" 
                              name="justificativa" 
                              rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Descreva resumidamente o motivo da medida disciplinar."
                              required>{{ old('justificativa') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">
                        Descreva resumidamente o motivo da medida disciplinar. (campo obrigatório)
                    </p>
                    @error('justificativa')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Grid de Campos -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Empresa -->
                    <div>
                        <label for="empresa" class="block text-sm font-medium text-gray-700 mb-2">
                            Empresa <span class="text-red-500">*</span>
                        </label>
                        <select id="empresa" 
                                name="empresa"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required>
                            <option value="">Selecione...</option>
                            <option value="printbag-embalagens" {{ old('empresa', 'printbag-embalagens') == 'printbag-embalagens' ? 'selected' : '' }}>Printbag Embalagens</option>
                            <option value="weisul-agricola" {{ old('empresa') == 'weisul-agricola' ? 'selected' : '' }}>Weisul Agrícola</option>
                            <option value="weisul-participacoes" {{ old('empresa') == 'weisul-participacoes' ? 'selected' : '' }}>Weisul Participações</option>
                            <option value="uw" {{ old('empresa') == 'uw' ? 'selected' : '' }}>UW</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            Empresa que o colaborador está.
                        </p>
                        @error('empresa')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Gestor -->
                    <div>
                        <label for="gestor" class="block text-sm font-medium text-gray-700 mb-2">
                            Gestor <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="gestor" 
                               name="gestor" 
                               value="{{ old('gestor') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Nome completo do gestor"
                               required>
                        <p class="mt-1 text-xs text-gray-500">
                            Nome completo do gestor solicitante.
                        </p>
                        @error('gestor')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nome do Colaborador -->
                    <div>
                        <label for="nome_colaborador" class="block text-sm font-medium text-gray-700 mb-2">
                            Nome do Colaborador <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="nome_colaborador" 
                               name="nome_colaborador" 
                               value="{{ old('nome_colaborador') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               placeholder="Nome completo do colaborador"
                               required>
                        <p class="mt-1 text-xs text-gray-500">
                            Nome completo do colaborador que terá movimentação.
                        </p>
                        @error('nome_colaborador')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tipo da Medida Disciplinar -->
                    <div>
                        <label for="tipo_medida_disciplinar" class="block text-sm font-medium text-gray-700 mb-2">
                            Tipo da Medida Disciplinar <span class="text-red-500">*</span>
                        </label>
                        <select id="tipo_medida_disciplinar" 
                                name="tipo_medida_disciplinar"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                required>
                            <option value="">Selecione o tipo de medida disciplinar...</option>
                            <option value="nenhum" {{ old('tipo_medida_disciplinar', 'nenhum') == 'nenhum' ? 'selected' : '' }}>Nenhum</option>
                            <option value="advertencia-verbal" {{ old('tipo_medida_disciplinar') == 'advertencia-verbal' ? 'selected' : '' }}>Advertência verbal</option>
                            <option value="advertencia-escrita" {{ old('tipo_medida_disciplinar') == 'advertencia-escrita' ? 'selected' : '' }}>Advertência escrita</option>
                            <option value="suspensao" {{ old('tipo_medida_disciplinar') == 'suspensao' ? 'selected' : '' }}>Suspensão</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            Assinale o tipo de medida disciplinar a ser aplicada.
                        </p>
                        @error('tipo_medida_disciplinar')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Data da Aplicação -->
                    <div>
                        <label for="data_aplicacao" class="block text-sm font-medium text-gray-700 mb-2">
                            Data da Aplicação da Medida Disciplinar
                        </label>
                        <div class="relative">
                            <input type="date" 
                                   id="data_aplicacao" 
                                   name="data_aplicacao"
                                   value="{{ old('data_aplicacao') }}"
                                   min="{{ date('Y-m-d') }}"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <svg class="h-5 w-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Data de início da solicitação.
                        </p>
                        @error('data_aplicacao')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Anexos -->
                <div>
                    <label for="attachments" class="block text-sm font-medium text-gray-700 mb-2">
                        Anexos (opcional)
                    </label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-gray-400 transition-colors">
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="mt-4">
                            <label for="attachments" class="cursor-pointer">
                                <span class="mt-2 block text-sm font-medium text-gray-900">
                                    Arraste e solte arquivos, cole capturas de tela ou 
                                    <span class="text-blue-600 hover:text-blue-500">navegar</span>
                                </span>
                            </label>
                            <input type="file" 
                                   id="attachments" 
                                   name="attachments[]" 
                                   multiple 
                                   accept="image/*,.pdf,.doc,.docx,.txt"
                                   class="hidden">
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        RH enviará o documento para aplicar a medida disciplinar.
                    </p>
                    <div id="attachment-success-messages" class="mt-2 space-y-1"></div>
                    @error('attachments')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Botões -->
                <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="{{ route('request-areas.show', 'gente-gestao') }}" 
                       class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        Cancelar
                    </a>
                    <button type="submit" 
                            class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Criar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Feedback de anexo de arquivos
    const attachmentsInput = document.getElementById('attachments');
    const successMessagesContainer = document.getElementById('attachment-success-messages');
    
    if (attachmentsInput && successMessagesContainer) {
        attachmentsInput.addEventListener('change', function(e) {
            const files = e.target.files;
            successMessagesContainer.innerHTML = ''; // Limpar mensagens anteriores
            
            if (files && files.length > 0) {
                Array.from(files).forEach(function(file) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'text-sm text-green-600 font-medium';
                    messageDiv.textContent = 'Arquivo ' + file.name + ' anexado com sucesso';
                    successMessagesContainer.appendChild(messageDiv);
                });
            }
        });
    }
    
    // Busca no select de Tipo de Medida Disciplinar
    const tipoMedidaSelect = document.getElementById('tipo_medida_disciplinar');
    if (tipoMedidaSelect) {
        const maxSize = Math.min(tipoMedidaSelect.options.length, 10);
        
        tipoMedidaSelect.addEventListener('focus', function() {
            this.size = maxSize;
        });

        tipoMedidaSelect.addEventListener('blur', function() {
            setTimeout(() => {
                this.size = 1;
            }, 200);
        });

        tipoMedidaSelect.addEventListener('change', function() {
            this.size = 1;
            this.blur();
        });

        tipoMedidaSelect.addEventListener('keypress', function(e) {
            const searchText = String.fromCharCode(e.which).toLowerCase();
            const options = Array.from(this.options);
            
            let foundIndex = -1;
            for (let i = this.selectedIndex + 1; i < options.length; i++) {
                if (options[i].text.toLowerCase().startsWith(searchText)) {
                    foundIndex = i;
                    break;
                }
            }
            
            if (foundIndex === -1) {
                for (let i = 0; i < this.selectedIndex; i++) {
                    if (options[i].text.toLowerCase().startsWith(searchText)) {
                        foundIndex = i;
                        break;
                    }
                }
            }
            
            if (foundIndex !== -1) {
                this.selectedIndex = foundIndex;
                this.scrollTop = options[foundIndex].offsetTop - this.offsetTop;
            }
        });
    }
});
</script>
@endsection

