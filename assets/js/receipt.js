/**
 * Fonctions pour la gestion de l'impression du reçu
 */

// Fonction pour imprimer le reçu
function printReceipt() {
    // Créer une nouvelle fenêtre pour le reçu
    const receiptWindow = window.open('', '_blank', 'width=800,height=600');
    
    // Récupérer les données de la commande
    const orderId = document.querySelector('.order-id').textContent;
    const orderDate = document.querySelector('.order-date').textContent;
    const orderStatus = document.querySelector('.order-status').textContent;
    const paymentMethod = document.querySelector('.payment-method').textContent;
    const totalAmount = document.querySelector('.total-amount').textContent;
    
    // Récupérer les informations du client
    const customerName = document.querySelector('.customer-name').textContent;
    const customerEmail = document.querySelector('.customer-email').textContent;
    const customerPhone = document.querySelector('.customer-phone').textContent;
    const customerAddress = document.querySelector('.customer-address').textContent;
    
    // Récupérer les articles de la commande
    const orderItems = [];
    document.querySelectorAll('.order-item').forEach(item => {
        orderItems.push({
            name: item.querySelector('.item-name').textContent,
            price: item.querySelector('.item-price').textContent,
            quantity: item.querySelector('.item-quantity').textContent,
            subtotal: item.querySelector('.item-subtotal').textContent
        });
    });
    
    // Construire le contenu HTML du reçu
    let receiptContent = `
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reçu Commande ${orderId}</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 20px;
                color: #333;
            }
            .receipt-container {
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
                border: 1px solid #ddd;
            }
            .receipt-header {
                text-align: center;
                margin-bottom: 20px;
                padding-bottom: 10px;
                border-bottom: 1px dashed #ccc;
            }
            .receipt-title {
                font-size: 24px;
                font-weight: bold;
                margin-bottom: 5px;
            }
            .receipt-subtitle {
                font-size: 14px;
                color: #666;
            }
            .receipt-info {
                display: flex;
                justify-content: space-between;
                margin-bottom: 20px;
            }
            .receipt-info-section {
                width: 48%;
            }
            .receipt-info-title {
                font-weight: bold;
                margin-bottom: 5px;
                font-size: 16px;
            }
            .receipt-info-item {
                margin-bottom: 5px;
                font-size: 14px;
            }
            .receipt-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            .receipt-table th {
                background-color: #f2f2f2;
                padding: 8px;
                text-align: left;
                font-weight: bold;
                border-bottom: 1px solid #ddd;
            }
            .receipt-table td {
                padding: 8px;
                border-bottom: 1px solid #ddd;
            }
            .receipt-table .text-end {
                text-align: right;
            }
            .receipt-total {
                text-align: right;
                font-weight: bold;
                font-size: 16px;
                margin-top: 10px;
                padding-top: 10px;
                border-top: 1px solid #ddd;
            }
            .receipt-footer {
                text-align: center;
                margin-top: 30px;
                font-size: 14px;
                color: #666;
            }
            @media print {
                body {
                    padding: 0;
                }
                .receipt-container {
                    border: none;
                }
                .no-print {
                    display: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="receipt-container">
            <div class="receipt-header">
                <div class="receipt-title">GuindoFood</div>
                <div class="receipt-subtitle">Reçu de commande</div>
            </div>
            
            <div class="receipt-info">
                <div class="receipt-info-section">
                    <div class="receipt-info-title">Informations de commande</div>
                    <div class="receipt-info-item"><strong>Numéro:</strong> ${orderId}</div>
                    <div class="receipt-info-item"><strong>Date:</strong> ${orderDate}</div>
                    <div class="receipt-info-item"><strong>Statut:</strong> ${orderStatus}</div>
                    <div class="receipt-info-item"><strong>Mode de paiement:</strong> ${paymentMethod}</div>
                </div>
                
                <div class="receipt-info-section">
                    <div class="receipt-info-title">Informations client</div>
                    <div class="receipt-info-item"><strong>Nom:</strong> ${customerName}</div>
                    <div class="receipt-info-item"><strong>Email:</strong> ${customerEmail}</div>
                    <div class="receipt-info-item"><strong>Téléphone:</strong> ${customerPhone}</div>
                    <div class="receipt-info-item"><strong>Adresse:</strong> ${customerAddress}</div>
                </div>
            </div>
            
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th class="col-product">Produit</th>
                        <th class="col-price">Prix unitaire</th>
                        <th class="col-qty">Quantité</th>
                        <th class="col-subtotal">Sous-total</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    // Ajouter les articles de la commande
    orderItems.forEach(item => {
        receiptContent += `
                    <tr>
                        <td>${item.name}</td>
                        <td>${item.price}</td>
                        <td>${item.quantity}</td>
                        <td class="text-end">${item.subtotal}</td>
                    </tr>
        `;
    });
    
    // Ajouter le total et le pied de page
    receiptContent += `
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                        <td class="text-end"><strong>${totalAmount}</strong></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="receipt-footer">
                <p>Merci pour votre commande!</p>
                <p>GuindoFood - contact@guindofood.com - +123 456 789</p>
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print();" style="padding: 8px 16px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Imprimer le reçu
                </button>
            </div>
        </div>
        
        <script>
            // Imprimer automatiquement
            window.onload = function() {
                // Attendre un court instant pour que tout soit chargé
                setTimeout(function() {
                    window.print();
                }, 500);
            };
        </script>
    </body>
    </html>
    `;
    
    // Écrire le contenu dans la nouvelle fenêtre
    receiptWindow.document.open();
    receiptWindow.document.write(receiptContent);
    receiptWindow.document.close();
}
