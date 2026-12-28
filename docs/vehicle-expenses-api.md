# Despesas de viaturas para integração

`GET https://movvi.com.pt/api/v1/vehicle-expenses?company_id=1`

Usar a autenticação existente da plataforma (`Authorization: Bearer <token>` e `Accept: application/json`). Requer a permissão `vehicle_expense_access`. O utilizador tem de pertencer à empresa pedida (titular ou motorista associado); apenas Admin pode escolher outra empresa. Esta alteração não cria credenciais nem atribui permissões.

## Consulta

- `company_id`: obrigatório.
- `per_page`: 1 a 200, por omissão 100.
- `after_id`: começa em 0. Enquanto `meta.has_more` for verdadeiro, repetir com `meta.next_after_id`.
- `updated_since`: opcional, `YYYY-MM-DD HH:mm:ss`, inclusivo, no fuso indicado em `meta.timezone`. Abrange atualizações e eliminações.

Cada item inclui `id`, `source_id`, `company_id`, `vehicle_id`, `license_plate`, `expense_type` (grupo), `supplier` (opcional), `supplier_tax_id`, `document_number`, `vin`, `date`, `description` (texto), `value`, `vat`, `currency`, `updated_at` e `deleted_at`. `value` e `vat` são os valores registados no formulário, sem conversão contabilística. A moeda é EUR. `date` é a data registada da despesa, não uma data de pagamento inferida. As despesas de viaturas arquivadas continuam incluídas; este endpoint mantém apenas despesas associadas a viaturas. As despesas gerais da frota com empresa explícita estão na API financeira.

## Evitar duplicados

Guardar uma associação única entre `source_id` (por exemplo `movvi:vehicle-expense:123`) e o identificador do lançamento criado no Conta Azul. Repetir uma consulta deve atualizar/reconciliar o mesmo lançamento, nunca criar outro apenas porque apareceu novamente na resposta. Se `deleted_at` estiver preenchido, reconciliar a anulação segundo as regras contabilísticas do destino; não criar uma despesa nova.

Na primeira sincronização, percorrer todas as páginas. Nas seguintes, recomeçar `after_id=0` com `updated_since` anterior ao início da última execução concluída, mantendo uma sobreposição para alterações concorrentes. Guardar o ponto de sincronização só após todas as páginas serem processadas com sucesso. A consulta é dinâmica, não uma fotografia transacional: fazer também reconciliações completas periódicas, sobretudo se mudar a empresa de uma viatura. Repetições são esperadas e devem ser idempotentes no consumidor.

## Modelo fornecido pelo Carlos

O ficheiro `Planilha_Modelo_ContaAzul.xls`, folha `Dados`, tem: Data de Competência, Data de Vencimento, Data de Pagamento, Valor, Categoria, Descrição, Cliente/Fornecedor, CNPJ/CPF Cliente/Fornecedor, Centro de Custo e Observações. O exemplo usa valores negativos para despesas.

O Movvi fornece data, valor, grupo, fornecedor, NIF, número da fatura, descrição, VIN e matrícula quando preenchidos. Vencimento e estado de pagamento estão nas despesas da empresa. Não preencher esses campos com dados inventados. O Carlos deve confirmar o tratamento do IVA e dos sinais/valores no destino, mapear grupo para categoria e, se pretendido, matrícula para centro de custo. Esta API fornece a origem; o conector e o controlo de duplicados no Conta Azul ficam a cargo da integração do Carlos.

## Grupos de despesas no site

Em Viaturas → Despesas da viatura, o campo Tipo de despesa aceita um grupo existente ou um novo nome. Ao guardar uma despesa, o nome fica disponível nas sugestões e no filtro da listagem. Os grupos antigos mantêm-se compatíveis, incluindo a apresentação de `Penus` como `Pneus`.

## Conferência financeira e faturas

Usar HTTPS, token Sanctum no cabeçalho Authorization Bearer, Accept application/json e conta de administrador ou do titular da empresa com permissão de acesso à área. Para associar lançamentos é necessária permissão de edição. Não incluir tokens nos links.

- GET `/api/v1/finance/expenses/company?company_id=1` para despesas gerais. O identificador segue o formato `movvi:company-expense:123`. Os campos incluem valor registado, quantidade, recorrência, vencimento, estado, referência, fornecedor e dados da fatura. Não gerar vários pagamentos com base numa única linha recorrente.
- GET `/api/v1/finance/expenses/vehicle?company_id=1` para viaturas e despesas gerais da frota. Estas últimas têm `vehicle_id` nulo. Despesas antigas sem viatura nem empresa ficam fora até classificação manual. Manter o mesmo centro de custos pelo ID da viatura quando a matrícula for atribuída.
- Ambos aceitam `after_id`, `per_page` e `updated_since`. O campo `attachments` contém caminhos relativos. Fazer GET autenticado no mesmo domínio para cada anexo. Os registos anulados não dão acesso aos ficheiros. Um anexo indica a existência de um ficheiro, sem certificação do seu conteúdo.
- PUT `/api/v1/finance/expenses/company/123/link` com JSON `{"company_id":1,"conta_azul_id":"id-do-lancamento"}` confirma a correspondência de um lançamento existente. Para viaturas usar `vehicle` em vez de `company`. Repetir a mesma ligação devolve 200. Uma correspondência diferente devolve 409 e requer conferência. Este pedido não cria movimentos na Conta Azul. Continuar a reservar o source_id no sistema consumidor antes de qualquer criação externa.
- No Movvi, o filtro de faturas em falta procura despesas sem ficheiro. O comando diário `php artisan expenses:remind` cria um aviso interno para o titular da empresa sete dias antes de cada vencimento semanal pendente, dentro do intervalo da despesa. O primeiro vencimento serve de referência. O registo do último aviso evita repetições no mesmo dia.
