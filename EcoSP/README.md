# EcoSP Back-end

## Endpoint de ecopontos

`GET /EcoSP/api/ecopoints.php`

Consulta a tabela `ecopoints` e relaciona os materiais aceitos por meio de `ecopoint_categories` e `categories`. A resposta contém um objeto por ecoponto, ordenado por `id` crescente, com a propriedade `accepted_categories`.

Exemplo resumido da estrutura:

```json
[
  {
    "id": 1,
    "name": "Nome do ecoponto",
    "address": "Endereço",
    "neighborhood": "Bairro",
    "latitude": -23.5,
    "longitude": -46.6,
    "operating_hours": "08:00 - 18:00",
    "contact_phone": "(11) 0000-0000",
    "accepted_categories": [
      {
        "id": 1,
        "name": "Plásticos e Garrafas PET",
        "slug": "plasticos",
        "icon_name": "plastic"
      }
    ]
  }
]
```

## Configuração

- Importe `schema_inicial.sql` no MySQL.
- Ajuste host, porta, banco, usuário e senha em `EcoSP/conexao.php`.
- Execute o projeto em um servidor PHP/Apache.
